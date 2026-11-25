<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('allocation_details', function (Blueprint $table) {
            $table->id();

            $table->foreignId('allocation_document_id')
                ->constrained('allocation_documents')
                ->restrictOnDelete();

            $table->foreignId('purchase_order_detail_id')
                ->constrained('purchase_order_details')
                ->restrictOnDelete();

            $table->foreignId('item_id')
                ->constrained('items')
                ->restrictOnDelete();

            $table->unsignedInteger('quantity')->default(0);

            $table->timestamps();

            // One PO Detail can only appear once per Allocation Document.
            $table->unique(
                ['allocation_document_id', 'purchase_order_detail_id'],
                'allocation_document_po_detail_unique'
            );

            $table->index('purchase_order_detail_id');
            $table->index('item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('allocation_details');
    }
};
