<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_order_details', function (Blueprint $table) {
            $table->foreignId('purchase_order_id')
                ->constrained('purchase_orders')
                ->cascadeOnDelete();

            $table->foreignId('item_id')
                ->constrained('items')
                ->restrictOnDelete();

            $table->unsignedInteger('quantity')->default(0);

            $table->decimal('unit_price', 15, 2)->default(0);

            $table->unique(
                ['purchase_order_id', 'item_id'],
                'po_item_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('purchase_order_details', function (Blueprint $table) {
            $table->dropUnique('po_item_unique');
            $table->dropConstrainedForeignId('purchase_order_id');
            $table->dropConstrainedForeignId('item_id');
            $table->dropColumn(['quantity', 'unit_price']);
        });
    }
};
