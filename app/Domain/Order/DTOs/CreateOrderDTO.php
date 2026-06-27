<?php

declare(strict_types=1);

namespace App\Domain\Order\DTOs;

final readonly class CreateOrderDTO
{
    /**
     * @param string $currency
     * @param string|null $notes
     * @param array<array{product_name: string, quantity: int, unit_price: float}> $items
     */
    public function __construct(
        public string $currency,
        public ?string $notes,
        public array $items,
    ) {
    }

    /**
     * Create DTO from validated Form Request input data.
     */
    public static function fromRequest(array $data): self
    {
        return new self(
            currency: $data['currency'] ?? 'USD',
            notes:    $data['notes'] ?? null,
            items:    $data['items'] ?? [],
        );
    }
}
