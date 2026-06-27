<?php

declare(strict_types=1);

namespace App\Domain\Payment\Exceptions;

use App\Domain\Exceptions\DomainException;

class PaymentNotAllowedException extends DomainException
{
    public function __construct(int $orderId, string $status)
    {
        parent::__construct("Payment is not allowed on order ID {$orderId} because its status is '{$status}'. Only confirmed orders can be paid.");
    }

    public function getStatusCode(): int
    {
        return 422;
    }

    public function getErrorCode(): string
    {
        return 'PAYMENT_NOT_ALLOWED';
    }
}
