<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Repositories;

use App\Domain\Order\Contracts\OrderRepositoryInterface;
use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Models\Order;
use App\Domain\Payment\Contracts\PaymentRepositoryInterface;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Payment\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RepositoriesTest extends TestCase
{
    use RefreshDatabase;

    private OrderRepositoryInterface $orderRepo;
    private PaymentRepositoryInterface $paymentRepo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->orderRepo = $this->app->make(OrderRepositoryInterface::class);
        $this->paymentRepo = $this->app->make(PaymentRepositoryInterface::class);
    }

    /**
     * Test container binding resolution.
     */
    public function test_repositories_resolve_correctly_from_container(): void
    {
        $this->assertInstanceOf(
            \App\Infrastructure\Repositories\EloquentOrderRepository::class,
            $this->orderRepo
        );
        $this->assertInstanceOf(
            \App\Infrastructure\Repositories\EloquentPaymentRepository::class,
            $this->paymentRepo
        );
    }

    /**
     * Test Order Repository operations.
     */
    public function test_order_repository_crud_operations(): void
    {
        $user = User::factory()->create();

        // 1. Create
        $order = $this->orderRepo->create([
            'user_id'      => $user->id,
            'status'       => OrderStatus::Pending,
            'currency'     => 'USD',
            'total_amount' => 150.00,
        ]);

        $this->assertInstanceOf(Order::class, $order);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'total_amount' => 150.00]);

        // 2. Find
        $found = $this->orderRepo->findById($order->id);
        $this->assertNotNull($found);
        $this->assertEquals($order->id, $found->id);

        // 3. Find For User
        $foundForUser = $this->orderRepo->findForUser($order->id, $user->id);
        $this->assertNotNull($foundForUser);

        $wrongUserFound = $this->orderRepo->findForUser($order->id, 9999);
        $this->assertNull($wrongUserFound);

        // 4. Paginate & Filter
        $paginated = $this->orderRepo->paginateForUser($user->id, 15, OrderStatus::Pending);
        $this->assertEquals(1, $paginated->total());

        $paginatedEmpty = $this->orderRepo->paginateForUser($user->id, 15, OrderStatus::Completed);
        $this->assertEquals(0, $paginatedEmpty->total());

        // 5. Update
        $updated = $this->orderRepo->update($order, ['status' => OrderStatus::Confirmed]);
        $this->assertTrue($updated);
        $this->assertEquals(OrderStatus::Confirmed, $order->fresh()->status);

        // 6. Save
        $order->notes = 'Updated notes';
        $saved = $this->orderRepo->save($order);
        $this->assertTrue($saved);
        $this->assertEquals('Updated notes', $order->fresh()->notes);

        // 7. Delete
        $deleted = $this->orderRepo->delete($order);
        $this->assertTrue($deleted);
        $this->assertSoftDeleted('orders', ['id' => $order->id]);
    }

    /**
     * Test Payment Repository operations.
     */
    public function test_payment_repository_operations(): void
    {
        $user = User::factory()->create();
        $order = Order::factory()->create(['user_id' => $user->id]);

        // 1. Create
        $payment = $this->paymentRepo->create([
            'order_id'               => $order->id,
            'user_id'                => $user->id,
            'gateway'                => 'stripe',
            'gateway_transaction_id' => 'tx_test_123',
            'amount'                 => 100.00,
            'currency'               => 'USD',
            'status'                 => PaymentStatus::Completed,
            'idempotency_key'        => 'key_test_xyz',
        ]);

        $this->assertInstanceOf(Payment::class, $payment);
        $this->assertDatabaseHas('payments', ['id' => $payment->id]);

        // 2. Find
        $found = $this->paymentRepo->findById($payment->id);
        $this->assertNotNull($found);
        $this->assertEquals($payment->id, $found->id);

        // 3. Find For User
        $foundForUser = $this->paymentRepo->findForUser($payment->id, $user->id);
        $this->assertNotNull($foundForUser);

        $wrongUserFound = $this->paymentRepo->findForUser($payment->id, 9999);
        $this->assertNull($wrongUserFound);

        // 4. Idempotency existence
        $this->assertTrue($this->paymentRepo->existsWithIdempotencyKey('key_test_xyz'));
        $this->assertFalse($this->paymentRepo->existsWithIdempotencyKey('non_existent_key'));

        // 5. Paginate for Order
        $paginated = $this->paymentRepo->paginateForOrder($order->id, $user->id);
        $this->assertEquals(1, $paginated->total());

        // 6. Save
        $payment->status = PaymentStatus::Failed;
        $saved = $this->paymentRepo->save($payment);
        $this->assertTrue($saved);
        $this->assertEquals(PaymentStatus::Failed, $payment->fresh()->status);
    }
}
