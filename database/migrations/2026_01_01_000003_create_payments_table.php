<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Creates the payments table with:
     * - idempotency_key UNIQUE: last line of defense against duplicate charges
     * - gateway_transaction_id UNIQUE + NULLABLE: null before gateway responds,
     *   unique once the gateway confirms. MySQL allows multiple NULLs in a UNIQUE index.
     * - gateway_response as JSON: each gateway returns different shapes;
     *   storing raw JSON preserves full audit trail without per-gateway columns
     * - user_id denormalized: faster audit queries, future multi-user scenarios
     * - NO soft deletes: payment records are immutable financial audit entries
     * - NO cascade delete from orders: payments must be preserved even if order is soft-deleted
     */
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')
                ->constrained('orders')
                ->restrictOnDelete(); // Never lose payment records when order is deleted

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete(); // Never lose payment records when user is deleted

            $table->string('gateway', 50);           // e.g. 'stripe', 'paypal'
            $table->string('gateway_transaction_id', 255)->nullable()->unique();
            $table->decimal('amount', 10, 2);
            $table->char('currency', 3);
            $table->unsignedTinyInteger('status')
                ->default(1)
                ->comment('1=pending, 2=processing, 3=completed, 4=failed')
                ->index();
            $table->json('gateway_response')->nullable(); // Raw gateway payload for audit
            $table->string('idempotency_key', 255)->unique(); // Prevents duplicate charges
            $table->timestamp('paid_at')->nullable();  // Set when status → completed

            $table->timestamps();

            // Composite index for common query: list payments for a user's order
            $table->index(['order_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
