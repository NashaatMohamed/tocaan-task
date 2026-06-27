<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Order\Models\Order;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Payment\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        return [
            'order_id'               => Order::factory(),
            'user_id'                => User::factory(),
            'gateway'                => fake()->randomElement(['stripe', 'paypal']),
            'gateway_transaction_id' => null,
            'amount'                 => fake()->randomFloat(2, 10, 1000),
            'currency'               => 'USD',
            'status'                 => PaymentStatus::Pending,
            'gateway_response'       => null,
            'idempotency_key'        => (string) Str::uuid(),
            'paid_at'                => null,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PaymentStatus::Pending,
        ]);
    }

    public function processing(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PaymentStatus::Processing,
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status'                 => PaymentStatus::Completed,
            'gateway_transaction_id' => 'ch_' . Str::random(24),
            'paid_at'                => now(),
            'gateway_response'       => ['status' => 'succeeded', 'object' => 'charge'],
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status'           => PaymentStatus::Failed,
            'gateway_response' => ['error' => 'card_declined', 'message' => 'Insufficient funds'],
        ]);
    }
}
