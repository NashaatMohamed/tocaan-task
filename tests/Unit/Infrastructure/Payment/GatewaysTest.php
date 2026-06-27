<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Payment;

use App\Domain\Payment\DTOs\PaymentDTO;
use App\Infrastructure\Payment\Gateways\MockGateway;
use App\Infrastructure\Payment\Gateways\PayPalGateway;
use App\Infrastructure\Payment\Gateways\StripeGateway;
use Tests\TestCase;

class GatewaysTest extends TestCase
{
    /**
     * Test MockGateway behavior.
     */
    public function test_mock_gateway_charge_and_refund(): void
    {
        $dto = new PaymentDTO(1, 1, 'mock', 100.00, 'USD', 'idemp_mock');
        $gateway = new MockGateway();

        // 1. Success path
        $result = $gateway->charge($dto);
        $this->assertTrue($result->isSuccess());
        $this->assertFalse($result->hasFailed());
        $this->assertStringStartsWith('mock_txn_', $result->transactionId);

        $refundResult = $gateway->refund($result->transactionId, 100.00);
        $this->assertTrue($refundResult->isSuccess());

        // 2. Failure path
        $gateway->setShouldSucceed(false, 'Card declined', 'CARD_DECLINED');
        $failResult = $gateway->charge($dto);
        $this->assertFalse($failResult->isSuccess());
        $this->assertTrue($failResult->hasFailed());
        $this->assertEquals('Card declined', $failResult->errorMessage);
        $this->assertEquals('CARD_DECLINED', $failResult->errorCode);
    }

    /**
     * Test StripeGateway behavior.
     */
    public function test_stripe_gateway_charge_and_refund(): void
    {
        $gateway = new StripeGateway();

        // 1. Success path
        $successDto = new PaymentDTO(1, 1, 'stripe', 50.00, 'USD', 'idemp_stripe', [
            'payment_method_token' => 'tok_visa',
        ]);
        $result = $gateway->charge($successDto);
        $this->assertTrue($result->isSuccess());
        $this->assertStringStartsWith('ch_stripe_', $result->transactionId);

        // 2. Failure path (declined card simulation)
        $failDto = new PaymentDTO(1, 1, 'stripe', 50.00, 'USD', 'idemp_stripe_fail', [
            'payment_method_token' => 'tok_declined',
        ]);
        $failResult = $gateway->charge($failDto);
        $this->assertTrue($failResult->hasFailed());
        $this->assertEquals('Your card was declined. Insufficient funds.', $failResult->errorMessage);
        $this->assertEquals('CARD_DECLINED', $failResult->errorCode);
    }

    /**
     * Test PayPalGateway behavior.
     */
    public function test_paypal_gateway_charge_and_refund(): void
    {
        $gateway = new PayPalGateway();

        // 1. Success path
        $successDto = new PaymentDTO(1, 1, 'paypal', 75.00, 'USD', 'idemp_paypal', [
            'payer_id' => 'payer_verified',
        ]);
        $result = $gateway->charge($successDto);
        $this->assertTrue($result->isSuccess());
        $this->assertStringStartsWith('PAYID-', $result->transactionId);

        // 2. Failure path (restricted payer account simulation)
        $failDto = new PaymentDTO(1, 1, 'paypal', 75.00, 'USD', 'idemp_paypal_fail', [
            'payer_id' => 'payer_declined',
        ]);
        $failResult = $gateway->charge($failDto);
        $this->assertTrue($failResult->hasFailed());
        $this->assertEquals('Payer account could not be charged.', $failResult->errorMessage);
        $this->assertEquals('PAYER_ACCOUNT_RESTRICTED', $failResult->errorCode);
    }
}
