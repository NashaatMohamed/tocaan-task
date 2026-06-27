<?php

declare(strict_types=1);

namespace App\Domain\Payment\Exceptions;

use App\Domain\Exceptions\DomainException;

class DuplicatePaymentException extends DomainException
{
    public function __construct(string $idempotencyKey)
    {
        parent::__construct("A transaction with idempotency key '{$idempotencyKey}' has already been processed or is processing.");
    }

    public function getStatusCode(): int
    {
        return 409;
    }

    public function getErrorCode(): string
    {
        return 'DUPLICATE_PAYMENT';
    }
}
