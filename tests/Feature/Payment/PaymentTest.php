<?php

declare(strict_types=1);

namespace Tests\Feature\Payment;

use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Models\Order;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Payment\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private string $token;
    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->token = auth()->login($this->user);
        
        $this->order = Order::factory()->confirmed()->create([
            'user_id'      => $this->user->id,
            'total_amount' => 100.00,
        ]);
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
     * Test successful payment processing.
     */
    public function test_user_can_process_payment_successfully(): void
    {
        $payload = [
            'gateway'         => 'mock',
            'amount'          => 100.00,
            'currency'        => 'USD',
            'idempotency_key' => 'key_success_http_1',
        ];

        $response = $this->authenticatedRequest('POST', "/api/v1/orders/{$this->order->id}/payments", $payload);

        $response->assertStatus(201)
            ->assertJsonPath('data.gateway', 'mock')
            ->assertJsonPath('data.amount', 100)
            ->assertJsonPath('data.status', 'completed');

        $this->assertNotNull($response->json('data.gateway_transaction_id'));

        $this->assertDatabaseHas('payments', [
            'order_id'        => $this->order->id,
            'status'          => PaymentStatus::Completed->value,
            'idempotency_key' => 'key_success_http_1',
        ]);

        $this->assertEquals(OrderStatus::Completed, $this->order->fresh()->status);
    }

    /**
     * Test payment on unconfirmed order fails.
     */
    public function test_payment_on_unconfirmed_order_fails_with_422(): void
    {
        $pendingOrder = Order::factory()->pending()->create([
            'user_id'      => $this->user->id,
            'total_amount' => 50.00,
        ]);

        $payload = [
            'gateway'         => 'mock',
            'amount'          => 50.00,
            'currency'        => 'USD',
            'idempotency_key' => 'key_pending_http_1',
        ];

        $response = $this->authenticatedRequest('POST', "/api/v1/orders/{$pendingOrder->id}/payments", $payload);

        $response->assertStatus(422)
            ->assertJson([
                'code' => 'PAYMENT_NOT_ALLOWED',
            ]);
    }

    /**
     * Test payment fails on overpayment validation.
     */
    public function test_payment_exceeding_order_balance_fails_with_422(): void
    {
        $payload = [
            'gateway'         => 'mock',
            'amount'          => 150.00,
            'currency'        => 'USD',
            'idempotency_key' => 'key_overpay_http_1',
        ];

        $response = $this->authenticatedRequest('POST', "/api/v1/orders/{$this->order->id}/payments", $payload);

        $response->assertStatus(422)
            ->assertJson([
                'code' => 'OVERPAYMENT',
            ]);
    }

    /**
     * Test duplicate payment checks.
     */
    public function test_payment_fails_on_duplicate_idempotency_key_with_409(): void
    {
        Payment::factory()->completed()->create([
            'idempotency_key' => 'key_duplicate_http_1',
        ]);

        $payload = [
            'gateway'         => 'mock',
            'amount'          => 10.00,
            'currency'        => 'USD',
            'idempotency_key' => 'key_duplicate_http_1',
        ];

        $response = $this->authenticatedRequest('POST', "/api/v1/orders/{$this->order->id}/payments", $payload);

        $response->assertStatus(409)
            ->assertJson([
                'code' => 'DUPLICATE_PAYMENT',
            ]);
    }

    /**
     * Test gateway failure handler.
     */
    public function test_payment_fails_on_gateway_decline_returning_502(): void
    {
        $payload = [
            'gateway'         => 'stripe',
            'amount'          => 50.00,
            'currency'        => 'USD',
            'idempotency_key' => 'key_decline_http_1',
            'gateway_payload' => [
                'payment_method_token' => 'tok_declined', // Triggers decline in StripeGateway
            ],
        ];

        $response = $this->authenticatedRequest('POST', "/api/v1/orders/{$this->order->id}/payments", $payload);

        $response->assertStatus(502)
            ->assertJson([
                'code' => 'GATEWAY_ERROR',
            ]);

        // Payment record must be saved as failed in DB despite 502 exception response
        $this->assertDatabaseHas('payments', [
            'order_id'        => $this->order->id,
            'status'          => PaymentStatus::Failed->value,
            'idempotency_key' => 'key_decline_http_1',
        ]);
    }

    /**
     * Test paginated list index retrieval.
     */
    public function test_user_can_list_payments_for_own_order_others_forbidden(): void
    {
        Payment::factory()->completed()->create([
            'order_id' => $this->order->id,
            'user_id'  => $this->user->id,
        ]);

        // Owner can access
        $response = $this->authenticatedRequest('GET', "/api/v1/orders/{$this->order->id}/payments");
        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'order_id', 'gateway', 'amount', 'currency', 'status', 'idempotency_key'],
                ],
            ]);

        // Other user is Forbidden
        $otherUser = User::factory()->create();
        $otherToken = auth()->login($otherUser);

        $forbiddenResponse = $this->withHeader('Authorization', "Bearer {$otherToken}")
            ->getJson("/api/v1/orders/{$this->order->id}/payments");

        $forbiddenResponse->assertStatus(403);
    }

    /**
     * Test show payment details endpoint.
     */
    public function test_user_can_view_own_payment_detail_others_forbidden(): void
    {
        $payment = Payment::factory()->completed()->create([
            'order_id' => $this->order->id,
            'user_id'  => $this->user->id,
        ]);

        // Owner can access
        $response = $this->authenticatedRequest('GET', "/api/v1/orders/{$this->order->id}/payments/{$payment->id}");
        $response->assertStatus(200)
            ->assertJsonPath('data.id', $payment->id)
            ->assertJsonPath('data.status', 'completed');

        // Other user is Forbidden
        $otherUser = User::factory()->create();
        $otherToken = auth()->login($otherUser);

        $forbiddenResponse = $this->withHeader('Authorization', "Bearer {$otherToken}")
            ->getJson("/api/v1/orders/{$this->order->id}/payments/{$payment->id}");

        $forbiddenResponse->assertStatus(403);
    }

    /**
     * Test show payment failure modes.
     */
    public function test_view_payment_fails_if_not_found_or_wrong_order(): void
    {
        $payment = Payment::factory()->completed()->create([
            'order_id' => $this->order->id,
            'user_id'  => $this->user->id,
        ]);

        // Non-existent payment returns 404
        $notFoundResponse = $this->authenticatedRequest('GET', "/api/v1/orders/{$this->order->id}/payments/9999");
        $notFoundResponse->assertStatus(404);

        // Wrong order ID returns 404
        $otherOrder = Order::factory()->create(['user_id' => $this->user->id]);
        $wrongOrderResponse = $this->authenticatedRequest('GET', "/api/v1/orders/{$otherOrder->id}/payments/{$payment->id}");
        $wrongOrderResponse->assertStatus(404);
    }
}
