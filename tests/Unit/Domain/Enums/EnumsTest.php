<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Enums;

use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Payment\Enums\PaymentStatus;
use Tests\TestCase;

class EnumsTest extends TestCase
{
    /**
     * Test OrderStatus transitions and actions.
     */
    public function test_order_status_enum_transitions_and_rules(): void
    {
        // Value mapping
        $this->assertEquals(1, OrderStatus::Pending->value);
        $this->assertEquals(2, OrderStatus::Confirmed->value);
        $this->assertEquals(3, OrderStatus::Cancelled->value);
        $this->assertEquals(4, OrderStatus::Completed->value);

        // Label mapping
        $this->assertEquals('pending', OrderStatus::Pending->label());
        $this->assertEquals('confirmed', OrderStatus::Confirmed->label());
        $this->assertEquals('cancelled', OrderStatus::Cancelled->label());
        $this->assertEquals('completed', OrderStatus::Completed->label());

        // State transition verification
        $this->assertTrue(OrderStatus::Pending->canTransitionTo(OrderStatus::Confirmed));
        $this->assertTrue(OrderStatus::Pending->canTransitionTo(OrderStatus::Cancelled));
        $this->assertFalse(OrderStatus::Pending->canTransitionTo(OrderStatus::Completed));

        $this->assertTrue(OrderStatus::Confirmed->canTransitionTo(OrderStatus::Completed));
        $this->assertTrue(OrderStatus::Confirmed->canTransitionTo(OrderStatus::Cancelled));
        $this->assertFalse(OrderStatus::Confirmed->canTransitionTo(OrderStatus::Pending));

        $this->assertFalse(OrderStatus::Completed->canTransitionTo(OrderStatus::Pending));
        $this->assertFalse(OrderStatus::Cancelled->canTransitionTo(OrderStatus::Confirmed));

        // Terminal state check
        $this->assertTrue(OrderStatus::Completed->isTerminal());
        $this->assertTrue(OrderStatus::Cancelled->isTerminal());
        $this->assertFalse(OrderStatus::Pending->isTerminal());
        $this->assertFalse(OrderStatus::Confirmed->isTerminal());

        // Allows payments check (BR-01)
        $this->assertTrue(OrderStatus::Confirmed->allowsPayment());
        $this->assertFalse(OrderStatus::Pending->allowsPayment());
        $this->assertFalse(OrderStatus::Completed->allowsPayment());
        $this->assertFalse(OrderStatus::Cancelled->allowsPayment());
    }

    /**
     * Test PaymentStatus transitions and checks.
     */
    public function test_payment_status_enum_checks(): void
    {
        // Value mapping
        $this->assertEquals(1, PaymentStatus::Pending->value);
        $this->assertEquals(2, PaymentStatus::Processing->value);
        $this->assertEquals(3, PaymentStatus::Completed->value);
        $this->assertEquals(4, PaymentStatus::Failed->value);

        // Label mapping
        $this->assertEquals('pending', PaymentStatus::Pending->label());
        $this->assertEquals('processing', PaymentStatus::Processing->label());
        $this->assertEquals('completed', PaymentStatus::Completed->label());
        $this->assertEquals('failed', PaymentStatus::Failed->label());

        // Terminal state check
        $this->assertTrue(PaymentStatus::Completed->isTerminal());
        $this->assertTrue(PaymentStatus::Failed->isTerminal());
        $this->assertFalse(PaymentStatus::Pending->isTerminal());
        $this->assertFalse(PaymentStatus::Processing->isTerminal());

        // Success checks
        $this->assertTrue(PaymentStatus::Completed->isSuccessful());
        $this->assertFalse(PaymentStatus::Failed->isSuccessful());
        $this->assertFalse(PaymentStatus::Pending->isSuccessful());
    }
}
