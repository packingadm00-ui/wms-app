<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('stock_snapshot_details', function (Blueprint $table) {
            $table->id();
            
            $table->foreignId('stock_snapshot_id')
                ->constrained('stock_snapshots')
                ->cascadeOnDelete();
            
            $table->foreignId('purchase_order_detail_id')
                ->constrained('purchase_order_details')
                ->restrictOnUpdate();
            
            $table->foreignId('item_id')
                ->constrained('items')
                ->restrictOnDelete();
            
            $table->string('bucket', 40);
            $table->integer('quantity');

            $table->timestamps();

            $table->index([
                'stock_snapshot_id',
                'purchase_order_detail_id',
                'item_id',
            ], 'stock_snapshot_details_lookup_idx');
            
            $table->unique([
                'stock_snapshot_id',
                'purchase_order_detail_id',
                'item_id',
                'bucket'
            ], 'stock_snapshot_details_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_snapshot_details');
    }
};
