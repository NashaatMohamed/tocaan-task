<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Application\Order\OrderService;
use App\Domain\Order\Contracts\OrderRepositoryInterface;
use App\Domain\Order\DTOs\CreateOrderDTO;
use App\Domain\Order\DTOs\UpdateOrderDTO;
use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Exceptions\OrderNotFoundException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Http\Requests\Order\UpdateOrderRequest;
use App\Http\Resources\OrderResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class OrderController extends Controller
{
    public function __construct(
        protected OrderRepositoryInterface $orderRepository,
        protected OrderService $orderService
    ) {
    }

    /**
     * Display a paginated listing of own orders.
     */
    public function index(Request $request): JsonResponse
    {
        $userId = (int) auth()->id();
        $perPage = (int) $request->query('per_page', '15');
        
        $statusFilter = null;
        if ($request->filled('status')) {
            $statusFilter = match ($request->query('status')) {
                'pending'   => OrderStatus::Pending,
                'confirmed' => OrderStatus::Confirmed,
                'cancelled' => OrderStatus::Cancelled,
                'completed' => OrderStatus::Completed,
                default     => null,
            };
        }

        $orders = $this->orderRepository->paginateForUser($userId, $perPage, $statusFilter);

        return $this->successResponse(
            data:    OrderResource::collection($orders),
            message: 'Orders retrieved successfully'
        );
    }

    /**
     * Store a newly created order.
     */
    public function store(StoreOrderRequest $request): JsonResponse
    {
        $dto = CreateOrderDTO::fromRequest($request->validated());

        $order = $this->orderService->createOrder((int) auth()->id(), $dto);

        return $this->successResponse(
            data:       new OrderResource($order),
            message:    'Order created successfully',
            statusCode: 201
        );
    }

    /**
     * Display the specified order.
     */
    public function show(int $id): JsonResponse
    {
        $order = $this->orderRepository->findById($id);

        if (! $order) {
            throw new OrderNotFoundException($id);
        }

        Gate::authorize('view', $order);

        return $this->successResponse(
            data:    new OrderResource($order),
            message: 'Order retrieved successfully'
        );
    }

    /**
     * Update the specified order in pending state.
     */
    public function update(int $id, UpdateOrderRequest $request): JsonResponse
    {
        $order = $this->orderRepository->findById($id);

        if (! $order) {
            throw new OrderNotFoundException($id);
        }

        Gate::authorize('update', $order);

        $dto = UpdateOrderDTO::fromRequest($request->validated());

        $updatedOrder = $this->orderService->updateOrder($id, (int) auth()->id(), $dto);

        return $this->successResponse(
            data:    new OrderResource($updatedOrder),
            message: 'Order updated successfully'
        );
    }

    /**
     * Delete the specified order (no payments allowed, soft deletes).
     */
    public function destroy(int $id): JsonResponse
    {
        $order = $this->orderRepository->findById($id);

        if (! $order) {
            throw new OrderNotFoundException($id);
        }

        Gate::authorize('delete', $order);

        $this->orderService->deleteOrder($id, (int) auth()->id());

        return $this->successResponse(null, 'Order deleted successfully', 200);
    }

    /**
     * Confirm a pending order.
     */
    public function confirm(int $id): JsonResponse
    {
        $order = $this->orderRepository->findById($id);

        if (! $order) {
            throw new OrderNotFoundException($id);
        }

        Gate::authorize('confirm', $order);

        $confirmedOrder = $this->orderService->confirmOrder($id, (int) auth()->id());

        return $this->successResponse(
            data:    new OrderResource($confirmedOrder),
            message: 'Order confirmed successfully'
        );
    }
}
