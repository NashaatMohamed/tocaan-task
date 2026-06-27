<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Order\Models\Order;
use App\Domain\Order\Models\OrderItem;
use App\Domain\Payment\Models\Payment;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Create default test user
        $testUser = User::factory()->create([
            'name'  => 'Test Owner',
            'email' => 'test@example.com',
        ]);

        // 2. Create some other random users
        $otherUsers = User::factory(3)->create();

        // Helper function to seed an order with items and calculate correct totals
        $createOrderWithItems = function (User $user, string $statusState, int $itemCount, float $paymentAmount = 0.0) {
            // Instantiate factory with status state
            $order = Order::factory()
                ->{$statusState}()
                ->create([
                    'user_id'      => $user->id,
                    'total_amount' => 0.0, // Recomputed dynamically below
                ]);

            // Add order items
            $items = OrderItem::factory($itemCount)->create([
                'order_id' => $order->id,
            ]);

            // Recompute total amount based on generated items
            $totalAmount = $items->sum('subtotal');
            $order->update(['total_amount' => $totalAmount]);

            // If a payment amount is requested, create a completed payment
            if ($paymentAmount > 0.0) {
                Payment::factory()
                    ->completed()
                    ->create([
                        'order_id' => $order->id,
                        'user_id'  => $user->id,
                        'amount'   => min($paymentAmount, $totalAmount),
                    ]);
            }

            return $order;
        };

        // 3. Seed orders for default test user (covers all scenarios & states)
        // Scenario A: Pending Order (no payments)
        $createOrderWithItems($testUser, 'pending', 2);

        // Scenario B: Confirmed Order (ready for payment)
        $createOrderWithItems($testUser, 'confirmed', 3);

        // Scenario C: Fully Paid Order (confirmed order that is fully paid, making status completed)
        $createOrderWithItems($testUser, 'completed', 2, 9999.0); // 9999.0 ensures it fully pays the dynamically generated total

        // Scenario D: Cancelled Order
        $createOrderWithItems($testUser, 'cancelled', 1);

        // 4. Seed random orders for other users
        foreach ($otherUsers as $user) {
            // Random mix of orders
            $createOrderWithItems($user, 'pending', fake()->numberBetween(1, 3));
            $createOrderWithItems($user, 'confirmed', fake()->numberBetween(1, 3));
            if (fake()->boolean()) {
                $createOrderWithItems($user, 'completed', fake()->numberBetween(1, 2), 9999.0);
            }
        }
    }
}
