<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Creates the orders table with:
     * - Soft deletes for safe deletion (BR-02: orders with payments cannot be hard-deleted)
     * - Status as VARCHAR to map to OrderStatus enum
     * - Denormalized total_amount for fast reads (recomputed on save from items)
     * - CHECK constraint enforcing total_amount > 0 (BR-03)
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete(); // Prevent deleting users who have orders

            $table->unsignedTinyInteger('status')
                ->default(1)
                ->comment('1=pending, 2=confirmed, 3=cancelled, 4=completed')
                ->index();
            $table->char('currency', 3)->default('USD');

            $table->decimal('total_amount', 10, 2);

            $table->text('notes')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });

        // Enforce total_amount > 0 at the database level (BR-03)
        // Blueprint::check() does not exist in Laravel — must use raw SQL.
        // Wrap in MySQL driver check since SQLite doesn't support adding constraints via ALTER TABLE.
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE orders ADD CONSTRAINT chk_orders_total_amount CHECK (total_amount > 0)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
