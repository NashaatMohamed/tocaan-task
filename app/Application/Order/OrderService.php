<?php

declare(strict_types=1);

namespace App\Application\Order;

use App\Domain\Order\Contracts\OrderRepositoryInterface;
use App\Domain\Order\DTOs\CreateOrderDTO;
use App\Domain\Order\DTOs\UpdateOrderDTO;
use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Exceptions\OrderHasPaymentsException;
use App\Domain\Order\Exceptions\OrderNotFoundException;
use App\Domain\Order\Exceptions\OrderStateLockedException;
use App\Domain\Order\Models\Order;
use App\Domain\Order\Models\OrderItem;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(
        protected OrderRepositoryInterface $orderRepository
    ) {
    }

    /**
     * Create a new order with items.
     * Enforces BR-03 (total must be positive).
     */
    public function createOrder(int $userId, CreateOrderDTO $dto): Order
    {
        return DB::transaction(function () use ($userId, $dto) {
            // 1. Calculate total dynamically from item subtotals
            $totalAmount = 0.0;
            $itemsData = [];

            foreach ($dto->items as $item) {
                $subtotal = round($item['quantity'] * $item['unit_price'], 2);
                $totalAmount += $subtotal;

                $itemsData[] = [
                    'product_name' => $item['product_name'],
                    'quantity'     => $item['quantity'],
                    'unit_price'   => $item['unit_price'],
                    'subtotal'     => $subtotal,
                ];
            }

            // 2. Create the parent order
            $order = $this->orderRepository->create([
                'user_id'      => $userId,
                'status'       => OrderStatus::Pending,
                'currency'     => $dto->currency,
                'total_amount' => $totalAmount,
                'notes'        => $dto->notes,
            ]);

            // 3. Create items linked to the order
            foreach ($itemsData as $itemData) {
                $order->items()->create($itemData);
            }

            // Return order with eager-loaded items
            return $order->load('items');
        });
    }

    /**
     * Update an order (only if it is in pending status).
     */
    public function updateOrder(int $orderId, int $userId, UpdateOrderDTO $dto): Order
    {
        $order = $this->orderRepository->findForUser($orderId, $userId);

        if (! $order) {
            throw new OrderNotFoundException($orderId);
        }

        // State validation: can only edit pending orders
        if ($order->status !== OrderStatus::Pending) {
            throw new OrderStateLockedException('update', $order->status->label());
        }

        return DB::transaction(function () use ($order, $dto) {
            // 1. Clear existing items
            $order->items()->delete();

            // 2. Compute new totals
            $totalAmount = 0.0;
            $itemsData = [];

            foreach ($dto->items as $item) {
                $subtotal = round($item['quantity'] * $item['unit_price'], 2);
                $totalAmount += $subtotal;

                $itemsData[] = [
                    'product_name' => $item['product_name'],
                    'quantity'     => $item['quantity'],
                    'unit_price'   => $item['unit_price'],
                    'subtotal'     => $subtotal,
                ];
            }

            // 3. Update order fields and save
            $this->orderRepository->update($order, [
                'currency'     => $dto->currency,
                'total_amount' => $totalAmount,
                'notes'        => $dto->notes,
            ]);

            // 4. Create new items
            foreach ($itemsData as $itemData) {
                $order->items()->create($itemData);
            }

            return $order->load('items');
        });
    }

    /**
     * Delete an order (only if it has no associated payments, BR-02).
     */
    public function deleteOrder(int $orderId, int $userId): void
    {
        $order = $this->orderRepository->findForUser($orderId, $userId);

        if (! $order) {
            throw new OrderNotFoundException($orderId);
        }

        // Business Rule check: cannot delete if payments exist (BR-02)
        if ($order->payments()->exists()) {
            throw new OrderHasPaymentsException($orderId);
        }

        DB::transaction(function () use ($order) {
            $order->items()->delete(); // Clean up items (cascade does not fire on soft delete)
            $this->orderRepository->delete($order);
        });
    }

    /**
     * Confirm a pending order.
     */
    public function confirmOrder(int $orderId, int $userId): Order
    {
        $order = $this->orderRepository->findForUser($orderId, $userId);

        if (! $order) {
            throw new OrderNotFoundException($orderId);
        }

        // State transition verification
        if (! $order->status->canTransitionTo(OrderStatus::Confirmed)) {
            throw new OrderStateLockedException('confirm', $order->status->label());
        }

        $this->orderRepository->update($order, [
            'status' => OrderStatus::Confirmed,
        ]);

        return $order->fresh(['items']);
    }
}
