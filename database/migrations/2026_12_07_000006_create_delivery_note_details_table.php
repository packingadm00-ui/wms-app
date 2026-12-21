<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('delivery_note_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_note_id')->constrained('delivery_notes')->restrictOnDelete();
            $table->foreignId('delivery_detail_id')->constrained('delivery_details')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->timestamps();

            $table->unique(['delivery_note_id', 'delivery_detail_id'], 'delivery_note_detail_unique');
            $table->index('delivery_detail_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_note_details');
    }
};
