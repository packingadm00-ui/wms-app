<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();

            // Nomor PO dari Customer
            $table->string('po_number', 100)->unique();

            // Customer
            $table->foreignId('customer_id')
                ->constrained('customers')
                ->restrictOnDelete();

            // Periode Order diinput manual
            $table->string('order_month', 20);
            $table->unsignedSmallInteger('order_year');

            // Tanggal PO diterima
            $table->date('po_date');

            // Estimasi waktu pengiriman
            $table->date('etd')->nullable();

            // Alamat pengiriman Customer
            $table->foreignId('customer_address_id')
                ->nullable()
                ->constrained('customer_addresses')
                ->nullOnDelete();

            // Status PO
            $table->enum('status', [
                'Draft',
                'Confirmed',
                'Closed',
                'Cancelled',
            ])->default('Draft');

            $table->text('notes')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_orders');
    }
};
