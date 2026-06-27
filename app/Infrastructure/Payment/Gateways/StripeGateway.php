<?php

declare(strict_types=1);

namespace App\Infrastructure\Payment\Gateways;

use App\Domain\Payment\Contracts\PaymentGatewayInterface;
use App\Domain\Payment\DTOs\PaymentDTO;
use App\Domain\Payment\ValueObjects\PaymentResult;

class StripeGateway implements PaymentGatewayInterface
{
    /**
     * Charge transaction via Stripe sandbox.
     */
    public function charge(PaymentDTO $dto): PaymentResult
    {
        $token = $dto->gatewayPayload['payment_method_token'] ?? null;

        // Simulated declines
        if ($token === 'tok_declined') {
            return PaymentResult::failure(
                errorMessage: 'Your card was declined. Insufficient funds.',
                errorCode:    'CARD_DECLINED',
                rawResponse:   [
                    'error' => [
                        'type'        => 'card_error',
                        'code'        => 'card_declined',
                        'decline_code'=> 'insufficient_funds',
                        'message'     => 'Your card was declined.',
                    ],
                ]
            );
        }

        // Simulated success
        return PaymentResult::success(
            transactionId: 'ch_stripe_' . bin2hex(random_bytes(12)),
            rawResponse:   [
                'id'                 => 'ch_stripe_success',
                'object'             => 'charge',
                'amount'             => (int) ($dto->amount * 100), // Stripe uses cents
                'currency'           => strtolower($dto->currency),
                'paid'               => true,
                'status'             => 'succeeded',
                'payment_method'     => 'pm_visa_debit',
                'idempotency_key'    => $dto->idempotencyKey,
            ]
        );
    }

    /**
     * Refund Stripe transaction.
     */
    public function refund(string $transactionId, float $amount): PaymentResult
    {
        return PaymentResult::success(
            transactionId: 're_stripe_' . bin2hex(random_bytes(12)),
            rawResponse:   [
                'id'     => 're_stripe_success',
                'object' => 'refund',
                'amount' => (int) ($amount * 100),
                'status' => 'succeeded',
            ]
        );
    }

    /**
     * Check support.
     */
    public function supports(string $gateway): bool
    {
        return $gateway === 'stripe';
    }

    /**
     * Get name.
     */
    public function getGatewayName(): string
    {
        return 'stripe';
    }
}
