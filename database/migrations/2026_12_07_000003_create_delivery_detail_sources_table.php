<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_detail_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_detail_id')->constrained('delivery_details')->restrictOnDelete();
            $table->foreignId('allocation_detail_id')->constrained('allocation_details')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->timestamps();

            $table->unique(['delivery_detail_id', 'allocation_detail_id'], 'delivery_source_detail_allocation_unique');
            $table->index('allocation_detail_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_detail_sources');
    }
};
