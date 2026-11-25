<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('po_etd_schedule_details', function (Blueprint $table) {
            $table->id();

            $table->foreignId('po_etd_schedule_id')
                ->constrained('po_etd_schedules')
                ->cascadeOnDelete();

            $table->foreignId('item_id')
                ->constrained('items')
                ->restrictOnDelete();

            $table->unsignedInteger('quantity')->default(0);

            $table->timestamps();

            $table->unique(
                ['po_etd_schedule_id', 'item_id'],
                'po_etd_schedule_item_unique'
            );

            $table->index('item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('po_etd_schedule_details');
    }
};
