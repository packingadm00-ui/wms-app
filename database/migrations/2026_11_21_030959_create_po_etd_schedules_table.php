<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('po_etd_schedules', function (Blueprint $table) {
            $table->id();

            // Related Purchase Order
            $table->foreignId('purchase_order_id')
                ->constrained('purchase_orders')
                ->restrictOnDelete();

            // Flexible weekly slot: W1, W2, W3, W4, W5, W6, etc.
            $table->string('slot_name', 20);

            // Shipping schedule
            $table->date('etd_date');

            // Planned delivery quantity
            $table->unsignedInteger('quantity')->default(0);

            $table->timestamps();

            // Prevent duplicate slot in the same PO
            $table->unique(
                ['purchase_order_id', 'slot_name'],
                'po_etd_schedule_slot_unique'
            );

            $table->index(['purchase_order_id', 'etd_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('po_etd_schedules');
    }
};
