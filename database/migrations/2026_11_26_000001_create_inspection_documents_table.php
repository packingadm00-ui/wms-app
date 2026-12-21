<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inspection_documents', function (Blueprint $table) {
            $table->id();

            // One Allocation Document can have only one Inspection Document.
            $table->foreignId('allocation_document_id')
                ->unique('inspection_documents_allocation_document_unique')
                ->constrained('allocation_documents')
                ->restrictOnDelete();

            $table->date('inspection_date');
            $table->enum('status', ['Draft', 'Completed'])->default('Draft');

            $table->foreignId('inspected_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('completed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['status', 'inspection_date'], 'inspection_documents_status_date_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inspection_documents');
    }
};
