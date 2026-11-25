<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_order_details', function (Blueprint $table) {
            $table->id();

            $table->foreignId('purchase_order_id')
                ->constrained('purchase_orders')
                ->cascadeOnDelete();

            $table->foreignId('item_id')
                ->constrained('items')
                ->restrictOnDelete();

            $table->unsignedInteger('quantity')->default(0);

            $table->decimal('unit_price', 15, 2)->default(0);

            $table->timestamps();

            // Satu Item hanya satu baris dalam satu PO.
            $table->unique(
                ['purchase_order_id', 'item_id'],
                'po_item_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_order_details');
    }
};
