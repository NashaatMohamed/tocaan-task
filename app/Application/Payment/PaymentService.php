<?php

declare(strict_types=1);

namespace App\Application\Payment;

use App\Domain\Order\Contracts\OrderRepositoryInterface;
use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Exceptions\OrderNotFoundException;
use App\Domain\Payment\Contracts\PaymentRepositoryInterface;
use App\Domain\Payment\DTOs\PaymentDTO;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Payment\Exceptions\DuplicatePaymentException;
use App\Domain\Payment\Exceptions\GatewayException;
use App\Domain\Payment\Exceptions\OverpaymentException;
use App\Domain\Payment\Exceptions\PaymentNotAllowedException;
use App\Domain\Payment\Models\Payment;
use App\Infrastructure\Payment\PaymentGatewayFactory;
use Illuminate\Support\Facades\DB;
use Throwable;

class PaymentService
{
    public function __construct(
        protected OrderRepositoryInterface $orderRepository,
        protected PaymentRepositoryInterface $paymentRepository,
        protected PaymentGatewayFactory $gatewayFactory
    ) {
    }

    /**
     * Process a payment for an order.
     */
    public function processPayment(PaymentDTO $dto): Payment
    {
        // 1. Fetch Order and check existence
        $order = $this->orderRepository->findById($dto->orderId);
        if (! $order) {
            throw new OrderNotFoundException($dto->orderId);
        }

        // 2. BR-01: Check order status is Confirmed
        if (! $order->status->allowsPayment()) {
            throw new PaymentNotAllowedException($order->id, $order->status->label());
        }

        // 3. Check Idempotency Key uniqueness
        if ($this->paymentRepository->existsWithIdempotencyKey($dto->idempotencyKey)) {
            throw new DuplicatePaymentException($dto->idempotencyKey);
        }

        // 4. BR-05: Check amount doesn't exceed remaining balance
        $remainingBalance = $order->remainingBalance();
        if ($dto->amount > $remainingBalance) {
            throw new OverpaymentException($order->id, $dto->amount, $remainingBalance);
        }

        // 5. Create Payment with status Pending
        $payment = $this->paymentRepository->create([
            'order_id'        => $dto->orderId,
            'user_id'         => $dto->userId,
            'gateway'         => $dto->gateway,
            'amount'          => $dto->amount,
            'currency'        => $dto->currency,
            'status'          => PaymentStatus::Pending,
            'idempotency_key' => $dto->idempotencyKey,
        ]);

        // 6. Resolve Gateway Strategy
        $gateway = $this->gatewayFactory->resolve($dto->gateway);

        // 7. Update status to Processing
        $this->paymentRepository->save($payment->fill(['status' => PaymentStatus::Processing]));

        // 8. Execute Charge on external Gateway (placed outside DB transaction blocks)
        try {
            $result = $gateway->charge($dto);
        } catch (Throwable $e) {
            // Handle unexpected SDK/Connection crashes, setting status to Failed
            $this->paymentRepository->save($payment->fill([
                'status'           => PaymentStatus::Failed,
                'gateway_response' => ['error' => 'gateway_crash', 'details' => $e->getMessage()],
            ]));

            throw new GatewayException($e->getMessage(), ['error' => $e->getMessage()]);
        }

        // 9. Persist payment result and adjust order state
        if ($result->isSuccess()) {
            return DB::transaction(function () use ($payment, $result, $order) {
                // Completed payment updates
                $this->paymentRepository->save($payment->fill([
                    'status'                 => PaymentStatus::Completed,
                    'gateway_transaction_id' => $result->transactionId,
                    'gateway_response'       => $result->rawResponse,
                    'paid_at'                => now(),
                ]));

                // Check if the order is fully paid now
                if ($order->fresh()->isPaid()) {
                    $this->orderRepository->update($order, [
                        'status' => OrderStatus::Completed,
                    ]);
                }

                return $payment;
            });
        }

        // Failed payment updates (outside transaction so it persists despite throwing the exception)
        $this->paymentRepository->save($payment->fill([
            'status'           => PaymentStatus::Failed,
            'gateway_response' => $result->rawResponse,
        ]));

        // Bubble up failure response
        throw new GatewayException(
            $result->errorMessage ?? 'Payment rejected by gateway',
            $result->rawResponse,
            $result->errorCode
        );
    }
}
