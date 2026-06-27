<?php

declare(strict_types=1);

namespace App\Domain\Order\Exceptions;

use App\Domain\Exceptions\DomainException;

class OrderHasPaymentsException extends DomainException
{
    public function __construct(int $orderId)
    {
        parent::__construct("Order with ID {$orderId} cannot be deleted because it has associated payments.");
    }

    public function getStatusCode(): int
    {
        return 422;
    }

    public function getErrorCode(): string
    {
        return 'ORDER_HAS_PAYMENTS';
    }
}
