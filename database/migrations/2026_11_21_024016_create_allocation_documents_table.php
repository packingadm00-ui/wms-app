<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('allocation_documents', function (Blueprint $table) {
            $table->id();

            // Allocation Identity
            $table->string('allocation_number', 50)->unique();
            $table->date('allocation_date');

            // Transaction Status
            $table->enum('status', [
                'Draft',
                'Posted',
                'Reversed',
            ])->default('Draft');

            // Notes
            $table->text('notes')->nullable();

            // User Information
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('posted_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('posted_at')->nullable();

            $table->foreignId('reversed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('reversed_at')->nullable();

            $table->text('reversal_reason')->nullable();

            $table->timestamps();

            // Indexes
            $table->index('allocation_date');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('allocation_documents');
    }
};
