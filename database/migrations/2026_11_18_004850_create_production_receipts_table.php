<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('production_receipts', function (Blueprint $table) {
            $table->id();

            // Receipt Identity
            $table->string('receipt_number')->unique();

            // Production Information
            $table->date('production_date');
            $table->time('hour_period');

            $table->string('line_name', 50);
            $table->string('lori_number', 50);

            // Warehouse Location
            $table->foreignId('location_id')
                ->constrained('locations')
                ->restrictOnDelete();

            // User Information
            $table->foreignId('received_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('notes')->nullable();

            // Transaction Status
            $table->enum('status', [
                'Draft',
                'Posted',
            ])->default('Draft');

            $table->timestamps();

            // Prevent duplicate batch
            $table->unique(
                [
                    'production_date',
                    'hour_period',
                    'line_name',
                    'lori_number',
                ],
                'production_receipt_batch_unique'
            );

            $table->index('production_date');
            $table->index('line_name');
            $table->index('lori_number');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('production_receipts');
    }
};
