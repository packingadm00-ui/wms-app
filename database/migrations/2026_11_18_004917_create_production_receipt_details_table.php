<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('production_receipt_details', function (Blueprint $table) {
            $table->id();

            $table->foreignId('production_receipt_id')
                ->constrained('production_receipts')
                ->cascadeOnDelete();

            $table->foreignId('item_id')
                ->constrained('items')
                ->restrictOnDelete();

            $table->unsignedInteger('quantity')->default(0);

            $table->enum('input_method', [
                'Scan',
                'Manual',
            ])->default('Scan');

            $table->timestamps();

            // One item only has one accumulated row per receipt.
            $table->unique(
                ['production_receipt_id', 'item_id'],
                'receipt_item_unique'
            );

            $table->index('item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('production_receipt_details');
    }
};
