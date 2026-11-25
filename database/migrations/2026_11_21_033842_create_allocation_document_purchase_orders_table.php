<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('allocation_document_purchase_orders', function (Blueprint $table) {
            $table->id();

            $table->foreignId('allocation_document_id')
                ->constrained('allocation_documents')
                ->restrictOnDelete();

            $table->foreignId('purchase_order_id')
                ->constrained('purchase_orders')
                ->restrictOnDelete();

            $table->timestamps();

            $table->unique(
                ['allocation_document_id', 'purchase_order_id'],
                'allocation_document_po_unique'
            );

            $table->index('purchase_order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('allocation_document_purchase_orders');
    }
};
