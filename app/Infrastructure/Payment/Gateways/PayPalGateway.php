<?php

declare(strict_types=1);

namespace App\Infrastructure\Payment\Gateways;

use App\Domain\Payment\Contracts\PaymentGatewayInterface;
use App\Domain\Payment\DTOs\PaymentDTO;
use App\Domain\Payment\ValueObjects\PaymentResult;

class PayPalGateway implements PaymentGatewayInterface
{
    /**
     * Charge transaction via PayPal sandbox.
     */
    public function charge(PaymentDTO $dto): PaymentResult
    {
        $payerId = $dto->gatewayPayload['payer_id'] ?? null;

        // Simulated declines
        if ($payerId === 'payer_declined') {
            return PaymentResult::failure(
                errorMessage: 'Payer account could not be charged.',
                errorCode:    'PAYER_ACCOUNT_RESTRICTED',
                rawResponse:   [
                    'name'    => 'UNPROCESSABLE_ENTITY',
                    'message' => 'The requested action could not be performed, semantically incorrect cache.',
                    'details' => [
                        [
                            'issue'       => 'PAYER_ACCOUNT_RESTRICTED',
                            'description' => 'The payer account has limits or restrictions.',
                        ],
                    ],
                ]
            );
        }

        // Simulated success
        return PaymentResult::success(
            transactionId: 'PAYID-' . strtoupper(bin2hex(random_bytes(10))),
            rawResponse:   [
                'id'             => 'PAYID-paypal-success',
                'intent'         => 'AUTHORIZE',
                'state'          => 'approved',
                'payer'          => [
                    'payment_method' => 'paypal',
                    'status'         => 'VERIFIED',
                ],
                'transactions'   => [
                    [
                        'amount' => [
                            'total'    => sprintf('%.2f', $dto->amount),
                            'currency' => strtoupper($dto->currency),
                        ],
                    ],
                ],
            ]
        );
    }

    /**
     * Refund PayPal transaction.
     */
    public function refund(string $transactionId, float $amount): PaymentResult
    {
        return PaymentResult::success(
            transactionId: 'REFID-' . strtoupper(bin2hex(random_bytes(10))),
            rawResponse:   [
                'id'    => 'REFID-paypal-success',
                'state' => 'completed',
            ]
        );
    }

    /**
     * Check support.
     */
    public function supports(string $gateway): bool
    {
        return $gateway === 'paypal';
    }

    /**
     * Get name.
     */
    public function getGatewayName(): string
    {
        return 'paypal';
    }
}
