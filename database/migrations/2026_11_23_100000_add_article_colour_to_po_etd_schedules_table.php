<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('po_etd_schedules', function (Blueprint $table) {
            $table->foreignId('article_id')
                ->nullable()
                ->after('purchase_order_id')
                ->constrained('articles')
                ->restrictOnDelete();

            $table->foreignId('article_colour_id')
                ->nullable()
                ->after('article_id')
                ->constrained('article_colours')
                ->restrictOnDelete();

            $table->dropUnique('po_etd_schedule_slot_unique');

            $table->unique(
                [
                    'purchase_order_id',
                    'article_id',
                    'article_colour_id',
                    'slot_name',
                ],
                'po_etd_schedule_po_article_colour_slot_unique'
            );

            $table->index(
                ['purchase_order_id', 'article_id', 'article_colour_id', 'etd_date'],
                'po_etd_schedule_article_colour_date_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('po_etd_schedules', function (Blueprint $table) {
            $table->dropUnique('po_etd_schedule_po_article_colour_slot_unique');
            $table->dropIndex('po_etd_schedule_article_colour_date_index');

            $table->dropConstrainedForeignId('article_colour_id');
            $table->dropConstrainedForeignId('article_id');

            // This may fail if multiple Article + Colour combinations already
            // use the same slot name in one PO. Clean up those duplicates first.
            $table->unique(
                ['purchase_order_id', 'slot_name'],
                'po_etd_schedule_slot_unique'
            );
        });
    }
};
