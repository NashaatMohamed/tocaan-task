<?php

declare(strict_types=1);

namespace App\Domain\Order\Exceptions;

use App\Domain\Exceptions\DomainException;

class OrderNotFoundException extends DomainException
{
    public function __construct(int $orderId)
    {
        parent::__construct("Order with ID {$orderId} was not found.");
    }

    public function getStatusCode(): int
    {
        return 404;
    }

    public function getErrorCode(): string
    {
        return 'ORDER_NOT_FOUND';
    }
}
