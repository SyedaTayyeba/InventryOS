<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained()->cascadeOnDelete();

            $table->enum('type', [
                'purchase_received',
                'sale_deduction',
                'transfer_in',
                'transfer_out',
                'adjustment',
                'return',
            ]);

            // Signed quantity: positive = stock in, negative = stock out.
            // Storing signed values means "current stock" is just SUM(quantity_change).
            $table->integer('quantity_change');
            $table->integer('quantity_before');
            $table->integer('quantity_after');

            // Polymorphic link back to the originating record (PurchaseOrder, Order,
            // a paired transfer movement, or null for manual adjustments).
            $table->nullableMorphs('reference');

            $table->foreignId('linked_warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete()
                ->comment('For transfers: the other warehouse in the pair');

            $table->text('reason')->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->index(['company_id', 'warehouse_id', 'product_id']);
            $table->index(['company_id', 'type']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
