<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('allocation_sources', function (Blueprint $table) {
            $table->id();

            $table->foreignId('allocation_detail_id')
                ->constrained('allocation_details')
                ->restrictOnDelete();

            $table->foreignId('production_receipt_detail_id')
                ->constrained('production_receipt_details')
                ->restrictOnDelete();

            $table->unsignedInteger('quantity')->default(0);

            $table->timestamps();

            // One source receipt detail only once per allocation detail.
            $table->unique(
                ['allocation_detail_id', 'production_receipt_detail_id'],
                'allocation_source_detail_unique'
            );

            $table->index('production_receipt_detail_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('allocation_sources');
    }
};
