<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_ledger_entries', function (Blueprint $table) {
            $table->index(
                ['purchase_order_detail_id', 'item_id', 'bucket', 'allocation_detail_id'],
                'stock_ledger_delivery_balance_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::table('stock_ledger_entries', function (Blueprint $table) {
            $table->dropIndex('stock_ledger_delivery_balance_idx');
        });
    }
};
