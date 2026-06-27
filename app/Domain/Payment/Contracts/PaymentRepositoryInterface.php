<?php

declare(strict_types=1);

namespace App\Domain\Payment\Contracts;

use App\Domain\Payment\Models\Payment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface PaymentRepositoryInterface
{
    /**
     * Find a payment by its ID.
     */
    public function findById(int $id): ?Payment;

    /**
     * Find a payment by ID ensuring it belongs to the user who owns the order.
     */
    public function findForUser(int $id, int $userId): ?Payment;

    /**
     * Fetch paginated payments associated with a specific order,
     * ensuring it belongs to the authenticated user.
     */
    public function paginateForOrder(int $orderId, int $userId, int $perPage = 15): LengthAwarePaginator;

    /**
     * Check if a payment with the given idempotency key exists.
     * Crucial for BR-06 and duplicate payment prevention.
     */
    public function existsWithIdempotencyKey(string $key): bool;

    /**
     * Persist a new Payment record.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): Payment;

    /**
     * Save an active Payment instance.
     */
    public function save(Payment $payment): bool;
}
