<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\DTOs;

use App\Domain\Order\DTOs\CreateOrderDTO;
use App\Domain\Order\DTOs\UpdateOrderDTO;
use App\Domain\Payment\DTOs\PaymentDTO;
use Tests\TestCase;

class DTOTest extends TestCase
{
    /**
     * Test CreateOrderDTO mapping.
     */
    public function test_create_order_dto_mapping(): void
    {
        $data = [
            'currency' => 'EUR',
            'notes'    => 'Fast delivery please',
            'items'    => [
                ['product_name' => 'Item A', 'quantity' => 2, 'unit_price' => 19.99],
                ['product_name' => 'Item B', 'quantity' => 1, 'unit_price' => 50.00],
            ],
        ];

        $dto = CreateOrderDTO::fromRequest($data);

        $this->assertEquals('EUR', $dto->currency);
        $this->assertEquals('Fast delivery please', $dto->notes);
        $this->assertCount(2, $dto->items);
        $this->assertEquals('Item A', $dto->items[0]['product_name']);
    }

    /**
     * Test UpdateOrderDTO mapping.
     */
    public function test_update_order_dto_mapping(): void
    {
        $data = [
            'currency' => 'USD',
            'notes'    => null,
            'items'    => [
                ['product_name' => 'Updated Item', 'quantity' => 5, 'unit_price' => 10.00],
            ],
        ];

        $dto = UpdateOrderDTO::fromRequest($data);

        $this->assertEquals('USD', $dto->currency);
        $this->assertNull($dto->notes);
        $this->assertCount(1, $dto->items);
        $this->assertEquals(5, $dto->items[0]['quantity']);
    }

    /**
     * Test PaymentDTO mapping.
     */
    public function test_payment_dto_mapping(): void
    {
        $data = [
            'gateway'         => 'stripe',
            'amount'          => '150.75',
            'currency'        => 'GBP',
            'idempotency_key' => 'idemp_key_123',
            'gateway_payload' => ['token' => 'tok_visa'],
        ];

        $dto = PaymentDTO::fromRequest(12, 5, $data);

        $this->assertEquals(12, $dto->orderId);
        $this->assertEquals(5, $dto->userId);
        $this->assertEquals('stripe', $dto->gateway);
        $this->assertEquals(150.75, $dto->amount);
        $this->assertEquals('GBP', $dto->currency);
        $this->assertEquals('idemp_key_123', $dto->idempotencyKey);
        $this->assertEquals(['token' => 'tok_visa'], $dto->gatewayPayload);
    }
}
