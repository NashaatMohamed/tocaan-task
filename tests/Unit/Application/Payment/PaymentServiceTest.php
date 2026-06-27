<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Payment;

use App\Application\Payment\PaymentService;
use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Exceptions\OrderNotFoundException;
use App\Domain\Order\Models\Order;
use App\Domain\Payment\DTOs\PaymentDTO;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Payment\Exceptions\DuplicatePaymentException;
use App\Domain\Payment\Exceptions\GatewayException;
use App\Domain\Payment\Exceptions\OverpaymentException;
use App\Domain\Payment\Exceptions\PaymentNotAllowedException;
use App\Domain\Payment\Models\Payment;
use App\Infrastructure\Payment\Gateways\MockGateway;
use App\Infrastructure\Payment\PaymentGatewayFactory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentServiceTest extends TestCase
{
    use RefreshDatabase;

    private PaymentService $service;
    private User $user;
    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = $this->app->make(PaymentService::class);
        $this->user = User::factory()->create();
        
        // Setup default confirmed order
        $this->order = Order::factory()->confirmed()->create([
            'user_id'      => $this->user->id,
            'total_amount' => 100.00,
        ]);
    }

    /**
     * Test successful full payment transition.
     */
    public function test_payment_processes_successfully_and_completes_order(): void
    {
        $dto = new PaymentDTO(
            orderId:        $this->order->id,
            userId:         $this->user->id,
            gateway:        'mock',
            amount:         100.00,
            currency:       'USD',
            idempotencyKey: 'idemp_success_1'
        );

        $payment = $this->service->processPayment($dto);

        $this->assertInstanceOf(Payment::class, $payment);
        $this->assertEquals(PaymentStatus::Completed, $payment->status);
        $this->assertNotNull($payment->gateway_transaction_id);
        
        // Assert order transitions to Completed (BR-06 / fully paid)
        $this->assertEquals(OrderStatus::Completed, $this->order->fresh()->status);
    }

    /**
     * Test payment on unconfirmed order fails (BR-01).
     */
    public function test_payment_fails_on_unconfirmed_order(): void
    {
        $pendingOrder = Order::factory()->pending()->create([
            'user_id'      => $this->user->id,
            'total_amount' => 50.00,
        ]);

        $dto = new PaymentDTO($pendingOrder->id, $this->user->id, 'mock', 50.00, 'USD', 'idemp_fail_1');

        $this->expectException(PaymentNotAllowedException::class);
        $this->expectExceptionMessage("Payment is not allowed on order ID {$pendingOrder->id} because its status is 'pending'.");

        $this->service->processPayment($dto);
    }

    /**
     * Test duplicate payment checks.
     */
    public function test_payment_fails_on_duplicate_idempotency_key(): void
    {
        Payment::factory()->completed()->create([
            'idempotency_key' => 'idemp_duplicate',
        ]);

        $dto = new PaymentDTO($this->order->id, $this->user->id, 'mock', 10.00, 'USD', 'idemp_duplicate');

        $this->expectException(DuplicatePaymentException::class);
        $this->expectExceptionMessage("A transaction with idempotency key 'idemp_duplicate' has already been processed or is processing.");

        $this->service->processPayment($dto);
    }

    /**
     * Test overpayment restriction (BR-05).
     */
    public function test_payment_fails_on_overpayment(): void
    {
        $dto = new PaymentDTO($this->order->id, $this->user->id, 'mock', 120.00, 'USD', 'idemp_overpay');

        $this->expectException(OverpaymentException::class);
        $this->expectExceptionMessage("Payment amount 120.00 exceeds remaining balance 100.00 of order ID {$this->order->id}.");

        $this->service->processPayment($dto);
    }

    /**
     * Test gateway failure handling.
     */
    public function test_payment_fails_when_gateway_declines(): void
    {
        // Bind MockGateway as singleton so we manipulate the exact instance resolved by the factory
        $mockGateway = new MockGateway();
        $this->app->instance(MockGateway::class, $mockGateway);
        
        $mockGateway->setShouldSucceed(false, 'Insufficient funds', 'INSUFFICIENT_FUNDS');

        $dto = new PaymentDTO($this->order->id, $this->user->id, 'mock', 50.00, 'USD', 'idemp_decline');

        $service = $this->app->make(PaymentService::class);

        try {
            $service->processPayment($dto);
            $this->fail('Expected GatewayException was not thrown.');
        } catch (GatewayException $e) {
            $this->assertEquals('Payment gateway error: Insufficient funds [Code: INSUFFICIENT_FUNDS]', $e->getMessage());
            
            // Confirm database records failed attempt
            $payment = Payment::where('idempotency_key', 'idemp_decline')->first();
            $this->assertNotNull($payment);
            $this->assertEquals(PaymentStatus::Failed, $payment->status);
            
            // Confirm order remains confirmed (not completed)
            $this->assertEquals(OrderStatus::Confirmed, $this->order->fresh()->status);
        }
    }

    /**
     * Test gateway crash exception handling.
     */
    public function test_payment_fails_and_saves_failed_status_on_gateway_throw(): void
    {
        // Force the factory mock driver to crash when charge is called
        $mockFactory = $this->createMock(PaymentGatewayFactory::class);
        $mockGateway = $this->createMock(MockGateway::class);
        
        $mockGateway->method('charge')->willThrowException(new \RuntimeException('Connection timed out'));
        $mockFactory->method('resolve')->willReturn($mockGateway);
        
        // Swap factory instance in container
        $this->app->instance(PaymentGatewayFactory::class, $mockFactory);

        $dto = new PaymentDTO($this->order->id, $this->user->id, 'mock', 50.00, 'USD', 'idemp_crash');

        // Resolve service AFTER swapping the factory instance
        $service = $this->app->make(PaymentService::class);

        try {
            $service->processPayment($dto);
            $this->fail('Expected GatewayException was not thrown.');
        } catch (GatewayException $e) {
            $this->assertEquals('Payment gateway error: Connection timed out', $e->getMessage());

            // Confirm payment saved as failed despite the crash
            $payment = Payment::where('idempotency_key', 'idemp_crash')->first();
            $this->assertNotNull($payment);
            $this->assertEquals(PaymentStatus::Failed, $payment->status);
            $this->assertEquals('Connection timed out', $payment->gateway_response['details']);
        }
    }
}
