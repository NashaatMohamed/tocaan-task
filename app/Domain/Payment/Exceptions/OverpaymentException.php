<?php

declare(strict_types=1);

namespace App\Domain\Payment\Exceptions;

use App\Domain\Exceptions\DomainException;

class OverpaymentException extends DomainException
{
    public function __construct(int $orderId, float $amount, float $remainingBalance)
    {
        parent::__construct(sprintf(
            "Payment amount %.2f exceeds remaining balance %.2f of order ID %d.",
            $amount,
            $remainingBalance,
            $orderId
        ));
    }

    public function getStatusCode(): int
    {
        return 422;
    }

    public function getErrorCode(): string
    {
        return 'OVERPAYMENT';
    }
}
