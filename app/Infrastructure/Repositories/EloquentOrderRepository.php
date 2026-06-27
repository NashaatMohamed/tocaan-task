<?php

declare(strict_types=1);

namespace App\Infrastructure\Repositories;

use App\Domain\Order\Contracts\OrderRepositoryInterface;
use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentOrderRepository implements OrderRepositoryInterface
{
    /**
     * Find an order by its ID (eager loading its items).
     */
    public function findById(int $id): ?Order
    {
        return Order::with('items')->find($id);
    }

    /**
     * Find an order by ID ensuring it belongs to a user (eager loading items).
     */
    public function findForUser(int $id, int $userId): ?Order
    {
        return Order::with('items')
            ->forUser($userId)
            ->find($id);
    }

    /**
     * Fetch paginated orders for a user, with optional status filter.
     */
    public function paginateForUser(int $userId, int $perPage = 15, ?OrderStatus $status = null): LengthAwarePaginator
    {
        $query = Order::with('items')->forUser($userId);

        if ($status !== null) {
            $query->byStatus($status);
        }

        return $query->latest()->paginate($perPage);
    }

    /**
     * Persist a new Order.
     */
    public function create(array $data): Order
    {
        return Order::create($data);
    }

    /**
     * Update an existing Order.
     */
    public function update(Order $order, array $data): bool
    {
        return $order->update($data);
    }

    /**
     * Delete an Order.
     */
    public function delete(Order $order): bool
    {
        return (bool) $order->delete();
    }

    /**
     * Save an active Order instance.
     */
    public function save(Order $order): bool
    {
        return $order->save();
    }
}
