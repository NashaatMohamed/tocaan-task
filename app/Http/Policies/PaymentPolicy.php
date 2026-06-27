<?php

declare(strict_types=1);

namespace App\Http\Policies;

use App\Domain\Order\Models\Order;
use App\Domain\Payment\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    /**
     * Determine whether the user can view the payment detail.
     */
    public function view(User $user, Payment $payment): bool
    {
        return $user->id === $payment->user_id;
    }

    /**
     * Determine whether the user can view payments for a specific order.
     * Enforces that the user must own the order to see its payments.
     */
    public function viewAnyForOrder(User $user, Order $order): bool
    {
        return $user->id === $order->user_id;
    }

    /**
     * Determine whether the user can create/initiate a payment for the order.
     * Enforces that only the order owner can process a payment.
     */
    public function create(User $user, Order $order): bool
    {
        return $user->id === $order->user_id;
    }
}
