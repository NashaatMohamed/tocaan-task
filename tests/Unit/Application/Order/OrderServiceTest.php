<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Order;

use App\Application\Order\OrderService;
use App\Domain\Order\Contracts\OrderRepositoryInterface;
use App\Domain\Order\DTOs\CreateOrderDTO;
use App\Domain\Order\DTOs\UpdateOrderDTO;
use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Exceptions\OrderHasPaymentsException;
use App\Domain\Order\Exceptions\OrderNotFoundException;
use App\Domain\Order\Exceptions\OrderStateLockedException;
use App\Domain\Order\Models\Order;
use App\Domain\Payment\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderServiceTest extends TestCase
{
    use RefreshDatabase;

    private OrderService $service;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = $this->app->make(OrderService::class);
        $this->user = User::factory()->create();
    }

    /**
     * Test successful creation of order.
     */
    public function test_create_order_calculates_total_and_persists(): void
    {
        $dto = new CreateOrderDTO(
            currency: 'USD',
            notes:    'Delivery notes',
            items:    [
                ['product_name' => 'Item A', 'quantity' => 2, 'unit_price' => 10.50], // Subtotal = 21.00
                ['product_name' => 'Item B', 'quantity' => 1, 'unit_price' => 5.00],  // Subtotal = 5.00
            ]
        );

        $order = $this->service->createOrder($this->user->id, $dto);

        $this->assertInstanceOf(Order::class, $order);
        $this->assertEquals(26.00, (float) $order->total_amount);
        $this->assertEquals(OrderStatus::Pending, $order->status);
        $this->assertCount(2, $order->items);
        $this->assertEquals('Item A', $order->items[0]->product_name);
        $this->assertEquals(21.00, (float) $order->items[0]->subtotal);
    }

    /**
     * Test successful update of pending order.
     */
    public function test_update_order_overwrites_items_and_recalculates_total(): void
    {
        $order = Order::factory()->pending()->create(['user_id' => $this->user->id]);
        $order->items()->create(['product_name' => 'Old Item', 'quantity' => 1, 'unit_price' => 100.00, 'subtotal' => 100.00]);

        $dto = new UpdateOrderDTO(
            currency: 'EUR',
            notes:    'Updated notes',
            items:    [
                ['product_name' => 'New Item', 'quantity' => 3, 'unit_price' => 15.00], // Subtotal = 45.00
            ]
        );

        $updatedOrder = $this->service->updateOrder($order->id, $this->user->id, $dto);

        $this->assertEquals('EUR', $updatedOrder->currency);
        $this->assertEquals('Updated notes', $updatedOrder->notes);
        $this->assertEquals(45.00, (float) $updatedOrder->total_amount);
        $this->assertCount(1, $updatedOrder->items);
        $this->assertEquals('New Item', $updatedOrder->items[0]->product_name);
        $this->assertDatabaseMissing('order_items', ['product_name' => 'Old Item']);
    }

    /**
     * Test update order fails on non-pending order.
     */
    public function test_update_order_fails_if_not_pending(): void
    {
        $order = Order::factory()->confirmed()->create(['user_id' => $this->user->id]);

        $dto = new UpdateOrderDTO('USD', null, []);

        $this->expectException(OrderStateLockedException::class);
        $this->expectExceptionMessage("Cannot update order because its status is 'confirmed'.");

        $this->service->updateOrder($order->id, $this->user->id, $dto);
    }

    /**
     * Test order deletion succeeds with no payments.
     */
    public function test_delete_order_succeeds_without_payments(): void
    {
        $order = Order::factory()->pending()->create(['user_id' => $this->user->id]);
        $order->items()->create(['product_name' => 'Item', 'quantity' => 1, 'unit_price' => 10.00, 'subtotal' => 10.00]);

        $this->service->deleteOrder($order->id, $this->user->id);

        $this->assertSoftDeleted('orders', ['id' => $order->id]);
        $this->assertDatabaseMissing('order_items', ['order_id' => $order->id]);
    }

    /**
     * Test order deletion fails if payments exist (BR-02).
     */
    public function test_delete_order_fails_if_payments_exist(): void
    {
        $order = Order::factory()->confirmed()->create(['user_id' => $this->user->id]);
        Payment::factory()->completed()->create([
            'order_id' => $order->id,
            'user_id'  => $this->user->id,
        ]);

        $this->expectException(OrderHasPaymentsException::class);
        $this->expectExceptionMessage("Order with ID {$order->id} cannot be deleted because it has associated payments.");

        $this->service->deleteOrder($order->id, $this->user->id);
    }

    /**
     * Test order confirmation succeeds.
     */
    public function test_confirm_order_transitions_status(): void
    {
        $order = Order::factory()->pending()->create(['user_id' => $this->user->id]);

        $confirmed = $this->service->confirmOrder($order->id, $this->user->id);

        $this->assertEquals(OrderStatus::Confirmed, $confirmed->status);
    }

    /**
     * Test order confirmation fails if not pending.
     */
    public function test_confirm_order_fails_if_already_confirmed(): void
    {
        $order = Order::factory()->confirmed()->create(['user_id' => $this->user->id]);

        $this->expectException(OrderStateLockedException::class);
        $this->expectExceptionMessage("Cannot confirm order because its status is 'confirmed'.");

        $this->service->confirmOrder($order->id, $this->user->id);
    }

    /**
     * Test exceptions throw correctly when order is missing.
     */
    public function test_service_throws_not_found_on_invalid_id(): void
    {
        $this->expectException(OrderNotFoundException::class);
        $this->service->confirmOrder(9999, $this->user->id);
    }
}
