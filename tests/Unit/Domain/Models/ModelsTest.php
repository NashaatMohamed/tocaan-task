<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Models;

use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Models\Order;
use App\Domain\Order\Models\OrderItem;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Payment\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test User model JWT implementation and relations.
     */
    public function test_user_model_attributes_and_relations(): void
    {
        $user = User::factory()->create();

        $this->assertInstanceOf(User::class, $user);
        $this->assertEquals($user->id, $user->getJWTIdentifier());
        $this->assertEquals([], $user->getJWTCustomClaims());
    }

    /**
     * Test Order model relationships, casts, and computations.
     */
    public function test_order_model_computations_and_relations(): void
    {
        $user = User::factory()->create();
        $order = Order::factory()->create([
            'user_id'      => $user->id,
            'total_amount' => 150.00,
            'status'       => OrderStatus::Confirmed,
        ]);

        $this->assertInstanceOf(User::class, $order->user);
        $this->assertEquals($user->id, $order->user->id);

        // Add item
        $item = OrderItem::factory()->create([
            'order_id'   => $order->id,
            'subtotal'   => 150.00,
        ]);

        $this->assertCount(1, $order->fresh()->items);
        $this->assertEquals($order->id, $order->items[0]->order_id);

        // Check computations initially (0 paid)
        $this->assertEquals(0.0, $order->totalPaid());
        $this->assertEquals(150.00, $order->remainingBalance());
        $this->assertFalse($order->isPaid());

        // Create completed payment
        Payment::factory()->completed()->create([
            'order_id' => $order->id,
            'user_id'  => $user->id,
            'amount'   => 100.00,
        ]);

        // Create pending payment (should not count towards totalPaid)
        Payment::factory()->pending()->create([
            'order_id' => $order->id,
            'user_id'  => $user->id,
            'amount'   => 50.00,
        ]);

        // Check computations again (100 paid)
        $this->assertEquals(100.00, $order->fresh()->totalPaid());
        $this->assertEquals(50.00, $order->fresh()->remainingBalance());
        $this->assertFalse($order->fresh()->isPaid());

        // Create another completed payment to fully pay the balance
        Payment::factory()->completed()->create([
            'order_id' => $order->id,
            'user_id'  => $user->id,
            'amount'   => 50.00,
        ]);

        $this->assertEquals(150.00, $order->fresh()->totalPaid());
        $this->assertEquals(0.0, $order->fresh()->remainingBalance());
        $this->assertTrue($order->fresh()->isPaid());
    }

    /**
     * Test Payment model relationships and casts.
     */
    public function test_payment_model_relations_and_casts(): void
    {
        $user = User::factory()->create();
        $order = Order::factory()->create(['user_id' => $user->id]);
        $payment = Payment::factory()->completed()->create([
            'order_id' => $order->id,
            'user_id'  => $user->id,
            'amount'   => 75.25,
        ]);

        $this->assertInstanceOf(Order::class, $payment->order);
        $this->assertInstanceOf(User::class, $payment->user);
        $this->assertEquals($order->id, $payment->order->id);
        $this->assertEquals($user->id, $payment->user->id);

        $this->assertEquals(PaymentStatus::Completed, $payment->status);
        $this->assertIsArray($payment->gateway_response);
        $this->assertInstanceOf(\DateTimeInterface::class, $payment->paid_at);
    }
}
