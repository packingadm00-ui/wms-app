<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inspection_details', function (Blueprint $table) {
            $table->id();

            $table->foreignId('inspection_document_id')
                ->constrained('inspection_documents')
                ->restrictOnDelete();

            $table->foreignId('allocation_detail_id')
                ->constrained('allocation_details')
                ->restrictOnDelete();

            // PASS is calculated: Allocation quantity minus these three categories.
            $table->unsignedInteger('bongkar_qty')->default(0);
            $table->unsignedInteger('b_grade_qty')->default(0);
            $table->unsignedInteger('inspect_100_qty')->default(0);

            $table->text('remark')->nullable();
            $table->timestamps();

            // One inspection row for each Allocation Detail in this document.
            $table->unique(
                ['inspection_document_id', 'allocation_detail_id'],
                'inspection_details_document_allocation_unique'
            );
            $table->index('allocation_detail_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inspection_details');
    }
};
