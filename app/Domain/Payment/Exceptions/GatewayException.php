<?php

declare(strict_types=1);

namespace App\Domain\Payment\Exceptions;

use App\Domain\Exceptions\DomainException;

class GatewayException extends DomainException
{
    private array $rawResponse;

    public function __construct(string $message, array $rawResponse = [], ?string $errorCode = null)
    {
        $codeString = $errorCode ? " [Code: {$errorCode}]" : "";
        parent::__construct("Payment gateway error: {$message}{$codeString}");
        $this->rawResponse = $rawResponse;
    }

    public function getStatusCode(): int
    {
        return 502; // Bad Gateway represents integration failure cleanly
    }

    public function getErrorCode(): string
    {
        return 'GATEWAY_ERROR';
    }

    /**
     * Get the raw response data from the gateway (for logging or internal usage).
     */
    public function getRawResponse(): array
    {
        return $this->rawResponse;
    }
}
