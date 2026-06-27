<?php

declare(strict_types=1);

namespace App\Infrastructure\Payment\Gateways;

use App\Domain\Payment\Contracts\PaymentGatewayInterface;
use App\Domain\Payment\DTOs\PaymentDTO;
use App\Domain\Payment\ValueObjects\PaymentResult;

class MockGateway implements PaymentGatewayInterface
{
    protected bool $shouldSucceed = true;
    protected string $errorMessage = 'Mock payment failed';
    protected ?string $errorCode = 'MOCK_DECLINED';

    /**
     * Configure the mock gateway outcome dynamically for testing.
     */
    public function setShouldSucceed(bool $shouldSucceed, string $message = 'Mock payment failed', ?string $code = 'MOCK_DECLINED'): self
    {
        $this->shouldSucceed = $shouldSucceed;
        $this->errorMessage = $message;
        $this->errorCode = $code;

        return $this;
    }

    /**
     * Charge transaction.
     */
    public function charge(PaymentDTO $dto): PaymentResult
    {
        if ($this->shouldSucceed) {
            return PaymentResult::success(
                transactionId: 'mock_txn_' . uniqid(),
                rawResponse:   ['status' => 'succeeded', 'gateway' => 'mock', 'amount' => $dto->amount]
            );
        }

        return PaymentResult::failure(
            errorMessage: $this->errorMessage,
            errorCode:    $this->errorCode,
            rawResponse:   ['status' => 'failed', 'gateway' => 'mock']
        );
    }

    /**
     * Refund transaction.
     */
    public function refund(string $transactionId, float $amount): PaymentResult
    {
        if ($this->shouldSucceed) {
            return PaymentResult::success(
                transactionId: 'mock_ref_' . uniqid(),
                rawResponse:   ['status' => 'refunded', 'gateway' => 'mock', 'amount' => $amount]
            );
        }

        return PaymentResult::failure(
            errorMessage: $this->errorMessage,
            errorCode:    $this->errorCode,
            rawResponse:   ['status' => 'failed', 'gateway' => 'mock']
        );
    }

    /**
     * Check supports.
     */
    public function supports(string $gateway): bool
    {
        return $gateway === 'mock';
    }

    /**
     * Get name.
     */
    public function getGatewayName(): string
    {
        return 'mock';
    }
}
