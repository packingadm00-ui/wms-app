<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('allocation_audits', function (Blueprint $table) {
            $table->id();

            $table->foreignId('allocation_document_id')
                ->constrained('allocation_documents')
                ->restrictOnDelete();

            $table->string('action', 30);
            $table->string('old_value', 50)->nullable();
            $table->string('new_value', 50)->nullable();
            $table->text('reason')->nullable();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Audit entries are append-only; no updated_at column is needed.
            $table->timestamp('created_at')->useCurrent();

            $table->index(
                ['allocation_document_id', 'created_at'],
                'allocation_audits_document_created_at_index'
            );
            $table->index('action');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('allocation_audits');
    }
};
