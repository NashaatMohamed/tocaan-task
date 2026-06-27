<?php

declare(strict_types=1);

namespace App\Domain\Order\Exceptions;

use App\Domain\Exceptions\DomainException;

class OrderStateLockedException extends DomainException
{
    public function __construct(string $action, string $currentStatus)
    {
        parent::__construct("Cannot {$action} order because its status is '{$currentStatus}'.");
    }

    public function getStatusCode(): int
    {
        return 422;
    }

    public function getErrorCode(): string
    {
        return 'ORDER_STATE_LOCKED';
    }
}
