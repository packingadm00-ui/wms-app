<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reinspection_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reinspection_document_id')
                ->constrained('reinspection_documents')->cascadeOnDelete();
            $table->foreignId('allocation_detail_id')
                ->constrained('allocation_details')->restrictOnDelete();
            $table->unsignedInteger('requested_qty');
            $table->unsignedInteger('pass_qty')->nullable();
            $table->string('remark')->nullable();
            $table->timestamps();

            $table->unique(
                ['reinspection_document_id', 'allocation_detail_id'],
                'reinspection_document_allocation_detail_unique'
            );
            $table->index(['allocation_detail_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reinspection_details');
    }
};
