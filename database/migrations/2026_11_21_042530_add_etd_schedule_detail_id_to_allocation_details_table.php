<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
                Schema::table('allocation_details', function (Blueprint $table) {

            // Create replacement index for the existing foreign key.
            $table->index(
                'allocation_document_id',
                'allocation_details_allocation_document_id_index'
            );

            // Remove old unique index.
            $table->dropUnique('allocation_document_po_detail_unique');

            // Create new unique index including ETD detail.
            $table->unique(
                [
                    'allocation_document_id',
                    'purchase_order_detail_id',
                    'po_etd_schedule_detail_id',
                ],
                'allocation_details_document_po_etd_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('allocation_details', function (Blueprint $table) {
            $table->dropUnique(
                'allocation_details_document_po_etd_unique'
            );

            $table->unique(
                [
                    'allocation_document_id',
                    'purchase_order_detail_id',
                ],
                'allocation_document_po_detail_unique'
            );

            $table->dropForeign(
                'allocation_details_po_etd_schedule_detail_id_foreign'
            );

            $table->dropColumn('po_etd_schedule_detail_id');
        });
    }
};