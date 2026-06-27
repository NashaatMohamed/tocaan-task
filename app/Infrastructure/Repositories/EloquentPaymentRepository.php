<?php

declare(strict_types=1);

namespace App\Infrastructure\Repositories;

use App\Domain\Payment\Contracts\PaymentRepositoryInterface;
use App\Domain\Payment\Models\Payment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentPaymentRepository implements PaymentRepositoryInterface
{
    /**
     * Find a payment by its ID.
     */
    public function findById(int $id): ?Payment
    {
        return Payment::find($id);
    }

    /**
     * Find a payment by ID ensuring it belongs to a user.
     */
    public function findForUser(int $id, int $userId): ?Payment
    {
        return Payment::where('id', $id)
            ->where('user_id', $userId)
            ->first();
    }

    /**
     * Fetch paginated payments for a specific order and user context.
     */
    public function paginateForOrder(int $orderId, int $userId, int $perPage = 15): LengthAwarePaginator
    {
        return Payment::forOrder($orderId)
            ->where('user_id', $userId)
            ->latest()
            ->paginate($perPage);
    }

    /**
     * Check if a payment with the given idempotency key exists.
     */
    public function existsWithIdempotencyKey(string $key): bool
    {
        return Payment::where('idempotency_key', $key)->exists();
    }

    /**
     * Persist a new Payment.
     */
    public function create(array $data): Payment
    {
        return Payment::create($data);
    }

    /**
     * Save an active Payment instance.
     */
    public function save(Payment $payment): bool
    {
        return $payment->save();
    }
}
