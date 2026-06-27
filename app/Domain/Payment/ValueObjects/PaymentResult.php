<?php

declare(strict_types=1);

namespace App\Domain\Payment\ValueObjects;

final readonly class PaymentResult
{
    /**
     * @param bool        $success        Whether the gateway accepted the charge.
     * @param string|null $transactionId  External transaction ID from the gateway (null on failure).
     * @param array<string, mixed> $rawResponse  The full raw response from the gateway (for audit).
     * @param string|null $errorMessage   Human-readable error from the gateway (null on success).
     * @param string|null $errorCode      Machine-readable error code from the gateway (null on success).
     */
    private function __construct(
        public readonly bool $success,
        public readonly ?string $transactionId,
        public readonly array $rawResponse,
        public readonly ?string $errorMessage,
        public readonly ?string $errorCode,
    ) {
    }

    public static function success(
        string $transactionId,
        array $rawResponse = [],
    ): self {
        return new self(
            success:       true,
            transactionId: $transactionId,
            rawResponse:   $rawResponse,
            errorMessage:  null,
            errorCode:     null,
        );
    }

    public static function failure(
        string $errorMessage,
        ?string $errorCode = null,
        array $rawResponse = [],
    ): self {
        return new self(
            success:       false,
            transactionId: null,
            rawResponse:   $rawResponse,
            errorMessage:  $errorMessage,
            errorCode:     $errorCode,
        );
    }

    public function isSuccess(): bool
    {
        return $this->success;
    }
    
    public function hasFailed(): bool
    {
        return ! $this->success;
    }
}
