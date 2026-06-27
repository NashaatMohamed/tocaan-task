<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Policies;

use App\Domain\Order\Models\Order;
use App\Domain\Payment\Models\Payment;
use App\Http\Policies\OrderPolicy;
use App\Http\Policies\PaymentPolicy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class PoliciesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test policy registration.
     */
    public function test_policies_are_correctly_registered(): void
    {
        $this->assertInstanceOf(OrderPolicy::class, Gate::getPolicyFor(Order::class));
        $this->assertInstanceOf(PaymentPolicy::class, Gate::getPolicyFor(Payment::class));
    }

    /**
     * Test OrderPolicy logic.
     */
    public function test_order_policy_authorizes_correctly(): void
    {
        $owner = User::factory()->create();
        $nonOwner = User::factory()->create();

        $order = Order::factory()->create(['user_id' => $owner->id]);

        $policy = new OrderPolicy();

        // Owner checks
        $this->assertTrue($policy->view($owner, $order));
        $this->assertTrue($policy->update($owner, $order));
        $this->assertTrue($policy->delete($owner, $order));
        $this->assertTrue($policy->confirm($owner, $order));

        // Non-owner checks
        $this->assertFalse($policy->view($nonOwner, $order));
        $this->assertFalse($policy->update($nonOwner, $order));
        $this->assertFalse($policy->delete($nonOwner, $order));
        $this->assertFalse($policy->confirm($nonOwner, $order));
    }

    /**
     * Test PaymentPolicy logic.
     */
    public function test_payment_policy_authorizes_correctly(): void
    {
        $owner = User::factory()->create();
        $nonOwner = User::factory()->create();

        $order = Order::factory()->create(['user_id' => $owner->id]);
        $payment = Payment::factory()->create([
            'order_id' => $order->id,
            'user_id'  => $owner->id,
        ]);

        $policy = new PaymentPolicy();

        // Owner checks
        $this->assertTrue($policy->view($owner, $payment));
        $this->assertTrue($policy->viewAnyForOrder($owner, $order));
        $this->assertTrue($policy->create($owner, $order));

        // Non-owner checks
        $this->assertFalse($policy->view($nonOwner, $payment));
        $this->assertFalse($policy->viewAnyForOrder($nonOwner, $order));
        $this->assertFalse($policy->create($nonOwner, $order));
    }
}
