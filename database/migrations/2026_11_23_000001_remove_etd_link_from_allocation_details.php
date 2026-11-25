<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('allocation_details', function (Blueprint $table) {
            // Restore one allocation line per PO detail in an allocation document.
            $table->dropUnique('allocation_details_document_po_etd_unique');

            $table->unique(
                ['allocation_document_id', 'purchase_order_detail_id'],
                'allocation_document_po_detail_unique'
            );

            // ETD scheduling is managed separately from allocation details.
            $table->dropForeign(
                'allocation_details_po_etd_schedule_detail_id_foreign'
            );

            $table->dropColumn('po_etd_schedule_detail_id');
        });
    }

    public function down(): void
    {
        Schema::table('allocation_details', function (Blueprint $table) {
            // Rollback restores the nullable link. Existing allocation rows
            // will have NULL because ETD is no longer part of allocation.
            $table->dropUnique('allocation_document_po_detail_unique');

            $table->unsignedBigInteger('po_etd_schedule_detail_id')->nullable();

            $table->foreign(
                'po_etd_schedule_detail_id',
                'allocation_details_po_etd_schedule_detail_id_foreign'
            )->references('id')->on('po_etd_schedule_details')->nullOnDelete();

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
};
