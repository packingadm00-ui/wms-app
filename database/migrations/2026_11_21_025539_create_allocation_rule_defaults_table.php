<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('allocation_rule_defaults', function (Blueprint $table) {
            $table->id();

            // Priority sequence
            $table->unsignedInteger('priority_order');

            // PO category: PROMO, PRE-PACK, UMA, DM-MP, BUFFER
            $table->string('po_category', 30);

            // Target percentage: 50, 75, or 100
            $table->unsignedTinyInteger('target_percentage');

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->unique(
                ['priority_order'],
                'allocation_rule_default_order_unique'
            );

            $table->index(['po_category', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('allocation_rule_defaults');
    }
};
