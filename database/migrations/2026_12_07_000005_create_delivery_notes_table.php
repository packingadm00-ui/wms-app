<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('delivery_notes', function (Blueprint $table) {
            $table->id();
            $table->string('note_number', 40)->unique();
            $table->foreignId('delivery_document_id')->constrained('delivery_documents')->restrictOnDelete();
            $table->date('note_date');
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('customer_address_id')->nullable()->constrained('customer_addresses')->nullOnDelete();
            $table->string('customer_name', 180)->nullable();
            $table->string('recipient_name', 180)->nullable();
            $table->string('recipient_phone', 50)->nullable();
            $table->text('delivery_address')->nullable();
            $table->string('delivery_city', 120)->nullable();
            $table->string('delivery_province', 120)->nullable();
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();
            $table->string('driver_name', 150)->nullable();
            $table->text('notes')->nullable();
            $table->enum('status', ['Draft', 'Issued', 'Void'])->default('Draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('issued_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->text('void_reason')->nullable();
            $table->timestamps();

            $table->index(['delivery_document_id', 'status'], 'delivery_notes_delivery_status_idx');
            $table->index(['customer_id', 'note_date'], 'delivery_notes_customer_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_notes');
    }
};
