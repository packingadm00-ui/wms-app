<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_document_id')->constrained('delivery_documents')->restrictOnDelete();
            $table->foreignId('purchase_order_detail_id')->constrained('purchase_order_details')->restrictOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            // Immutable commercial snapshot from the exact Purchase Order Detail.
            $table->decimal('hpp', 15, 2)->default(0);
            $table->decimal('ppn_percentage', 5, 2)->default(0);
            $table->decimal('inc_ppn', 15, 2)->default(0);
            $table->timestamps();

            $table->unique(['delivery_document_id', 'purchase_order_detail_id', 'item_id'], 'delivery_detail_doc_pod_item_unique');
            $table->index(['purchase_order_detail_id', 'item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_details');
    }
};
