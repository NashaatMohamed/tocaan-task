<?php

declare(strict_types=1);

namespace App\Domain\Payment\Contracts;

use App\Domain\Payment\DTOs\PaymentDTO;
use App\Domain\Payment\ValueObjects\PaymentResult;

interface PaymentGatewayInterface
{
    /**
     * Charge a transaction via the gateway provider.
     */
    public function charge(PaymentDTO $dto): PaymentResult;

    /**
     * Refund a completed payment transaction.
     */
    public function refund(string $transactionId, float $amount): PaymentResult;

    /**
     * Check if this gateway supports a given gateway identifier string (e.g. 'stripe').
     */
    public function supports(string $gateway): bool;

    /**
     * Get the descriptive identifier name of this gateway (e.g. 'stripe').
     */
    public function getGatewayName(): string;
}
