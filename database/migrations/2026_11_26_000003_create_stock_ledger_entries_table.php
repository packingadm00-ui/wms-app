<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('allocation_detail_id')
                ->constrained('allocation_details')->restrictOnDelete();
            $table->foreignId('purchase_order_detail_id')
                ->constrained('purchase_order_details')->restrictOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->string('bucket', 40);
            $table->string('source_type', 40);
            $table->unsignedBigInteger('source_id');
            $table->integer('quantity');
            $table->string('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // One current contribution per source/detail/bucket. Re-syncing a
            // completed Inspection updates this contribution instead of duplicating stock.
            $table->unique(
                ['source_type', 'source_id', 'allocation_detail_id', 'bucket'],
                'stock_ledger_source_detail_bucket_unique'
            );
            $table->index(['item_id', 'purchase_order_detail_id', 'bucket'], 'stock_ledger_balance_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_ledger_entries');
    }
};
