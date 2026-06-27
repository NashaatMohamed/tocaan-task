<?php

declare(strict_types=1);

namespace App\Domain\Order\Contracts;

use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface OrderRepositoryInterface
{
    /**
     * Find an order by its ID.
     */
    public function findById(int $id): ?Order;

    /**
     * Find an order by its ID ensuring it belongs to a specific user.
     * Enforces security scoping (BR-04/BR-08).
     */
    public function findForUser(int $id, int $userId): ?Order;

    /**
     * Fetch a paginated list of orders for a specific user.
     * Optionally filters by OrderStatus.
     */
    public function paginateForUser(int $userId, int $perPage = 15, ?OrderStatus $status = null): LengthAwarePaginator;

    /**
     * Persist a new Order.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): Order;

    /**
     * Update an existing Order.
     *
     * @param array<string, mixed> $data
     */
    public function update(Order $order, array $data): bool;

    /**
     * Delete an Order.
     */
    public function delete(Order $order): bool;

    /**
     * Save an active Order instance.
     */
    public function save(Order $order): bool;
}
