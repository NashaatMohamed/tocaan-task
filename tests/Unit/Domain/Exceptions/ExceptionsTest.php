<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Exceptions;

use App\Domain\Order\Exceptions\OrderHasPaymentsException;
use App\Domain\Order\Exceptions\OrderNotFoundException;
use App\Domain\Payment\Exceptions\DuplicatePaymentException;
use App\Domain\Payment\Exceptions\GatewayException;
use App\Domain\Payment\Exceptions\OverpaymentException;
use App\Domain\Payment\Exceptions\PaymentNotAllowedException;
use Illuminate\Http\Request;
use Tests\TestCase;

class ExceptionsTest extends TestCase
{
    /**
     * Test OrderNotFoundException rendering.
     */
    public function test_order_not_found_exception_rendering(): void
    {
        $exception = new OrderNotFoundException(42);

        $response = $exception->render(new Request());

        $this->assertEquals(404, $response->getStatusCode());
        $this->assertEquals([
            'message' => 'Order with ID 42 was not found.',
            'code'    => 'ORDER_NOT_FOUND',
        ], json_decode($response->getContent(), true));
    }

    /**
     * Test OrderHasPaymentsException rendering.
     */
    public function test_order_has_payments_exception_rendering(): void
    {
        $exception = new OrderHasPaymentsException(123);

        $response = $exception->render(new Request());

        $this->assertEquals(422, $response->getStatusCode());
        $this->assertEquals([
            'message' => 'Order with ID 123 cannot be deleted because it has associated payments.',
            'code'    => 'ORDER_HAS_PAYMENTS',
        ], json_decode($response->getContent(), true));
    }

    /**
     * Test PaymentNotAllowedException rendering.
     */
    public function test_payment_not_allowed_exception_rendering(): void
    {
        $exception = new PaymentNotAllowedException(456, 'pending');

        $response = $exception->render(new Request());

        $this->assertEquals(422, $response->getStatusCode());
        $this->assertEquals([
            'message' => "Payment is not allowed on order ID 456 because its status is 'pending'. Only confirmed orders can be paid.",
            'code'    => 'PAYMENT_NOT_ALLOWED',
        ], json_decode($response->getContent(), true));
    }

    /**
     * Test DuplicatePaymentException rendering.
     */
    public function test_duplicate_payment_exception_rendering(): void
    {
        $exception = new DuplicatePaymentException('key_abc_123');

        $response = $exception->render(new Request());

        $this->assertEquals(409, $response->getStatusCode());
        $this->assertEquals([
            'message' => "A transaction with idempotency key 'key_abc_123' has already been processed or is processing.",
            'code'    => 'DUPLICATE_PAYMENT',
        ], json_decode($response->getContent(), true));
    }

    /**
     * Test OverpaymentException rendering.
     */
    public function test_overpayment_exception_rendering(): void
    {
        $exception = new OverpaymentException(789, 150.00, 100.00);

        $response = $exception->render(new Request());

        $this->assertEquals(422, $response->getStatusCode());
        $this->assertEquals([
            'message' => 'Payment amount 150.00 exceeds remaining balance 100.00 of order ID 789.',
            'code'    => 'OVERPAYMENT',
        ], json_decode($response->getContent(), true));
    }

    /**
     * Test GatewayException rendering.
     */
    public function test_gateway_exception_rendering(): void
    {
        $rawResponse = ['error' => 'insufficient_funds', 'decline_code' => 'card_declined'];
        $exception = new GatewayException('Card declined', $rawResponse, 'CARD_DECLINED');

        $response = $exception->render(new Request());

        $this->assertEquals(502, $response->getStatusCode());
        $this->assertEquals([
            'message' => 'Payment gateway error: Card declined [Code: CARD_DECLINED]',
            'code'    => 'GATEWAY_ERROR',
        ], json_decode($response->getContent(), true));
        $this->assertEquals($rawResponse, $exception->getRawResponse());
    }
}
