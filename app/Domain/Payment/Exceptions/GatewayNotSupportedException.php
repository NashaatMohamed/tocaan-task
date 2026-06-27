<?php

declare(strict_types=1);

namespace App\Domain\Payment\Exceptions;

use App\Domain\Exceptions\DomainException;

class GatewayNotSupportedException extends DomainException
{
    public function __construct(string $gateway)
    {
        parent::__construct("The payment gateway '{$gateway}' is not supported or is currently disabled.");
    }

    public function getStatusCode(): int
    {
        return 422;
    }

    public function getErrorCode(): string
    {
        return 'GATEWAY_NOT_SUPPORTED';
    }
}
