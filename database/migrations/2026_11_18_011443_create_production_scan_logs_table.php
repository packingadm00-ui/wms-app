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
        Schema::create('production_scan_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('production_receipt_id')
                ->constrained('production_receipts')
                ->cascadeOnDelete();
            
            $table->foreignId('item_id')
                ->constrained('items')
                ->restrictOnDelete();
            
            $table->unsignedInteger('quantity')->default(1);

            $table->enum('input_method', [
                'Scan',
                'Manual',
            ])->default('Scan');

            $table->foreignId('input_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->dateTime('scanned_at');

            $table->timestamps();

            $table->index(
                ['production_receipt_id', 'item_id'],
                'scan_receipt_item_index'
            );

            $table->index('scanned_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('production_scan_logs');
    }
};
