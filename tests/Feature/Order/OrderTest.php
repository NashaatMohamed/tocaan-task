<?php

declare(strict_types=1);

namespace Tests\Feature\Order;

use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Models\Order;
use App\Domain\Payment\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->token = auth()->login($this->user);
    }

    /**
     * Helper to call API endpoints with token.
     */
    protected function authenticatedRequest(string $method, string $uri, array $data = [])
    {
        return $this->withHeader('Authorization', "Bearer {$this->token}")
            ->json($method, $uri, $data);
    }

    /**
     * Test paginated list retrieval.
     */
    public function test_user_can_list_own_orders_with_pagination_and_filters(): void
    {
        // 1. Create orders for current user
        Order::factory()->pending()->create(['user_id' => $this->user->id]);
        Order::factory()->confirmed()->create(['user_id' => $this->user->id]);

        // 2. Create order for a different user
        $otherUser = User::factory()->create();
        Order::factory()->pending()->create(['user_id' => $otherUser->id]);

        // Request index
        $response = $this->authenticatedRequest('GET', '/api/v1/orders');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'status', 'currency', 'total_amount', 'notes', 'created_at', 'updated_at'],
                ],
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
                'links' => ['first', 'last', 'prev', 'next'],
            ]);

        // Filter by status
        $filterResponse = $this->authenticatedRequest('GET', '/api/v1/orders?status=confirmed');
        $filterResponse->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', 'confirmed');
    }

    /**
     * Test successful creation of order.
     */
    public function test_user_can_create_order_with_items(): void
    {
        $payload = [
            'currency' => 'EUR',
            'notes'    => 'Fragile package',
            'items'    => [
                ['product_name' => 'Laptop Bag', 'quantity' => 1, 'unit_price' => 45.00],
                ['product_name' => 'Mouse', 'quantity' => 2, 'unit_price' => 15.00],
            ],
        ];

        $response = $this->authenticatedRequest('POST', '/api/v1/orders', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('data.currency', 'EUR')
            ->assertJsonPath('data.total_amount', 75)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonCount(2, 'data.items')
            ->assertJsonPath('data.items.0.product_name', 'Laptop Bag')
            ->assertJsonPath('data.items.1.subtotal', 30);

        $this->assertDatabaseHas('orders', [
            'user_id'      => $this->user->id,
            'total_amount' => 75.00,
        ]);
    }

    /**
     * Test validation on order creation.
     */
    public function test_create_order_fails_on_validation_errors(): void
    {
        // 1. Missing currency / items
        $response = $this->authenticatedRequest('POST', '/api/v1/orders', []);
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['currency', 'items']);

        // 2. Quantity less than 1 / negative unit price
        $payload = [
            'currency' => 'USD',
            'items' => [
                ['product_name' => 'Item', 'quantity' => 0, 'unit_price' => -5.00],
            ],
        ];
        $response = $this->authenticatedRequest('POST', '/api/v1/orders', $payload);
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['items.0.quantity', 'items.0.unit_price']);
    }

    /**
     * Test order detail view and security ownership scoping.
     */
    public function test_user_can_view_own_order_detail_others_forbidden(): void
    {
        $order = Order::factory()->pending()->create(['user_id' => $this->user->id]);
        $order->items()->create(['product_name' => 'Gadget', 'quantity' => 1, 'unit_price' => 10.00, 'subtotal' => 10.00]);

        // Owner can access
        $response = $this->authenticatedRequest('GET', "/api/v1/orders/{$order->id}");
        $response->assertStatus(200)
            ->assertJsonPath('data.id', $order->id)
            ->assertJsonCount(1, 'data.items');

        // Other user is Forbidden
        $otherUser = User::factory()->create();
        $otherToken = auth()->login($otherUser);

        $forbiddenResponse = $this->withHeader('Authorization', "Bearer {$otherToken}")
            ->getJson("/api/v1/orders/{$order->id}");

        $forbiddenResponse->assertStatus(403);
    }

    /**
     * Test successful update.
     */
    public function test_user_can_update_pending_order(): void
    {
        $order = Order::factory()->pending()->create(['user_id' => $this->user->id]);
        $order->items()->create(['product_name' => 'Item', 'quantity' => 1, 'unit_price' => 10.00, 'subtotal' => 10.00]);

        $payload = [
            'currency' => 'EUR',
            'notes'    => 'New note',
            'items'    => [
                ['product_name' => 'New Item', 'quantity' => 2, 'unit_price' => 20.00], // Subtotal = 40.00
            ],
        ];

        $response = $this->authenticatedRequest('PUT', "/api/v1/orders/{$order->id}", $payload);

        $response->assertStatus(200)
            ->assertJsonPath('data.currency', 'EUR')
            ->assertJsonPath('data.total_amount', 40)
            ->assertJsonCount(1, 'data.items');
    }

    /**
     * Test update fails if status is not pending.
     */
    public function test_update_fails_if_status_is_not_pending(): void
    {
        $order = Order::factory()->confirmed()->create(['user_id' => $this->user->id]);

        $payload = [
            'currency' => 'USD',
            'items'    => [['product_name' => 'Item', 'quantity' => 1, 'unit_price' => 10.00]],
        ];

        $response = $this->authenticatedRequest('PUT', "/api/v1/orders/{$order->id}", $payload);

        $response->assertStatus(422)
            ->assertJson([
                'code' => 'ORDER_STATE_LOCKED',
            ]);
    }

    /**
     * Test successful soft-delete.
     */
    public function test_user_can_delete_pending_order_without_payments(): void
    {
        $order = Order::factory()->pending()->create(['user_id' => $this->user->id]);
        $order->items()->create(['product_name' => 'Item', 'quantity' => 1, 'unit_price' => 10.00, 'subtotal' => 10.00]);

        $response = $this->authenticatedRequest('DELETE', "/api/v1/orders/{$order->id}");

        $response->assertStatus(200)
            ->assertJson([
                'message'     => 'Order deleted successfully',
                'status_code' => 200,
            ]);
        $this->assertSoftDeleted('orders', ['id' => $order->id]);
    }

    /**
     * Test delete fails if payments exist.
     */
    public function test_delete_fails_if_payments_exist(): void
    {
        $order = Order::factory()->confirmed()->create(['user_id' => $this->user->id]);
        Payment::factory()->completed()->create([
            'order_id' => $order->id,
            'user_id'  => $this->user->id,
        ]);

        $response = $this->authenticatedRequest('DELETE', "/api/v1/orders/{$order->id}");

        $response->assertStatus(422)
            ->assertJson([
                'code' => 'ORDER_HAS_PAYMENTS',
            ]);
    }

    /**
     * Test order confirmation.
     */
    public function test_user_can_confirm_pending_order(): void
    {
        $order = Order::factory()->pending()->create(['user_id' => $this->user->id]);

        $response = $this->authenticatedRequest('POST', "/api/v1/orders/{$order->id}/confirm");

        $response->assertStatus(200)
            ->assertJsonPath('data.status', 'confirmed');
    }
}
