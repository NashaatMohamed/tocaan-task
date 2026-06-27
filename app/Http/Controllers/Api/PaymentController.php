<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Application\Payment\PaymentService;
use App\Domain\Order\Contracts\OrderRepositoryInterface;
use App\Domain\Order\Exceptions\OrderNotFoundException;
use App\Domain\Payment\Contracts\PaymentRepositoryInterface;
use App\Domain\Payment\DTOs\PaymentDTO;
use App\Domain\Payment\Models\Payment;
use App\Http\Controllers\Controller;
use App\Http\Requests\Payment\ProcessPaymentRequest;
use App\Http\Resources\PaymentResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PaymentController extends Controller
{
    public function __construct(
        protected OrderRepositoryInterface $orderRepository,
        protected PaymentRepositoryInterface $paymentRepository,
        protected PaymentService $paymentService
    ) {
    }

    /**
     * Display a listing of payments for a specific order.
     */
    public function index(int $orderId, Request $request): JsonResponse
    {
        $order = $this->orderRepository->findById($orderId);
        if (! $order) {
            throw new OrderNotFoundException($orderId);
        }

        // Authorize view list access via PaymentPolicy (BR-04/BR-08 checks)
        Gate::authorize('viewAnyForOrder', [Payment::class, $order]);

        $perPage = (int) $request->query('per_page', '15');
        $payments = $this->paymentRepository->paginateForOrder($orderId, (int) auth()->id(), $perPage);

        return $this->successResponse(
            data:    PaymentResource::collection($payments),
            message: 'Payments retrieved successfully'
        );
    }

    /**
     * Store a newly processed payment.
     */
    public function store(int $orderId, ProcessPaymentRequest $request): JsonResponse
    {
        $order = $this->orderRepository->findById($orderId);
        if (! $order) {
            throw new OrderNotFoundException($orderId);
        }

        // Authorize creation access via PaymentPolicy (BR-04 checks)
        Gate::authorize('create', [Payment::class, $order]);

        $dto = PaymentDTO::fromRequest($orderId, (int) auth()->id(), $request->validated());

        $payment = $this->paymentService->processPayment($dto);

        return $this->successResponse(
            data:       new PaymentResource($payment),
            message:    'Payment processed successfully',
            statusCode: 201
        );
    }

    /**
     * Display payment details.
     */
    public function show(int $orderId, int $id): JsonResponse
    {
        $payment = $this->paymentRepository->findById($id);

        // Security scope check: payment must exist and belong to the correct order ID
        if (! $payment || $payment->order_id !== $orderId) {
            throw new NotFoundHttpException('Payment record was not found.');
        }

        Gate::authorize('view', $payment);

        return $this->successResponse(
            data:    new PaymentResource($payment),
            message: 'Payment details retrieved successfully'
        );
    }
}
