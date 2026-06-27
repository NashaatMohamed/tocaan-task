<?php

declare(strict_types=1);

namespace App\Domain\Payment\DTOs;

final readonly class PaymentDTO
{
    /**
     * @param int $orderId
     * @param int $userId
     * @param string $gateway
     * @param float $amount
     * @param string $currency
     * @param string $idempotencyKey
     * @param array<string, mixed> $gatewayPayload
     */
    public function __construct(
        public int $orderId,
        public int $userId,
        public string $gateway,
        public float $amount,
        public string $currency,
        public string $idempotencyKey,
        public array $gatewayPayload = [],
    ) {
    }

    /**
     * Create DTO from validated Form Request and authenticated User context.
     */
    public static function fromRequest(int $orderId, int $userId, array $data): self
    {
        return new self(
            orderId:          $orderId,
            userId:           $userId,
            gateway:          $data['gateway'],
            amount:           (float) $data['amount'],
            currency:         $data['currency'] ?? 'USD',
            idempotencyKey:   $data['idempotency_key'],
            gatewayPayload:   $data['gateway_payload'] ?? [],
        );
    }
}
