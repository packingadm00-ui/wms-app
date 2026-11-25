<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('allocation_document_rules', function (Blueprint $table) {
            $table->id();

            $table->foreignId('allocation_document_id')
                ->constrained('allocation_documents')
                ->restrictOnDelete();

            $table->unsignedInteger('priority_order');

            $table->string('po_category', 30);

            $table->unsignedTinyInteger('target_percentage');

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->unique(
                ['allocation_document_id', 'priority_order'],
                'allocation_document_rule_order_unique'
            );

            $table->index(
                ['allocation_document_id', 'po_category', 'is_active'],
                'allocation_document_rule_category_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('allocation_document_rules');
    }
};
