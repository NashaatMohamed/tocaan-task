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
     * Creates the order_items table with:
     * - Price snapshot columns (product_name, unit_price) — values frozen at time of purchase
     * - Stored subtotal for audit integrity (quantity * unit_price at creation time)
     * - CASCADE delete: when an order is deleted, its items are deleted automatically
     * - CHECK constraints ensuring quantity > 0 and unit_price > 0
     */
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')
                ->constrained('orders')
                ->cascadeOnDelete(); // Items are meaningless without their order

            // Price snapshot — frozen at creation, never updated
            $table->string('product_name', 255);
            $table->unsignedSmallInteger('quantity');
            $table->decimal('unit_price', 10, 2);
            $table->decimal('subtotal', 10, 2); // Stored: quantity * unit_price

            $table->timestamps();
        });

        // DB-level guards against invalid data (Blueprint::check() not supported in Laravel)
        // Wrap in MySQL driver check since SQLite doesn't support adding constraints via ALTER TABLE.
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE order_items ADD CONSTRAINT chk_order_items_quantity CHECK (quantity > 0)');
            DB::statement('ALTER TABLE order_items ADD CONSTRAINT chk_order_items_unit_price CHECK (unit_price > 0)');
            DB::statement('ALTER TABLE order_items ADD CONSTRAINT chk_order_items_subtotal CHECK (subtotal > 0)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
