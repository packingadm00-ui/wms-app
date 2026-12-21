<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function hasIndex(string $table, string $index): bool
    {
        return DB::table('information_schema.statistics')
            ->where('table_schema', DB::getDatabaseName())
            ->where('table_name', $table)
            ->where('index_name', $index)
            ->exists();
    }

    public function up(): void
    {
        // Add the missing column first. Default preserves any existing rows.
        if (! Schema::hasColumn('reinspection_details', 'repair_type')) {
            Schema::table('reinspection_details', function (Blueprint $table) {
                $table->string('repair_type', 30)->default('BONGKAR')->after('allocation_detail_id');
            });
        }

        // MySQL may require a separate index while the old unique index is dropped.
        if (! $this->hasIndex('reinspection_details', 'reinspection_details_document_fk_idx')) {
            Schema::table('reinspection_details', function (Blueprint $table) {
                $table->index('reinspection_document_id', 'reinspection_details_document_fk_idx');
            });
        }

        if ($this->hasIndex('reinspection_details', 'reinspection_document_allocation_detail_unique')) {
            Schema::table('reinspection_details', function (Blueprint $table) {
                $table->dropUnique('reinspection_document_allocation_detail_unique');
            });
        }

        if (! $this->hasIndex('reinspection_details', 'reinspection_document_allocation_type_unique')) {
            Schema::table('reinspection_details', function (Blueprint $table) {
                $table->unique(
                    ['reinspection_document_id', 'allocation_detail_id', 'repair_type'],
                    'reinspection_document_allocation_type_unique'
                );
            });
        }

        // The new composite unique index starts with the FK column, so it supports the FK.
        if ($this->hasIndex('reinspection_details', 'reinspection_details_document_fk_idx')) {
            Schema::table('reinspection_details', function (Blueprint $table) {
                $table->dropIndex('reinspection_details_document_fk_idx');
            });
        }

        DB::table('reinspection_documents')
            ->where('status', 'Pending')
            ->update(['status' => 'Draft']);
    }

    public function down(): void
    {
        // Intentionally non-destructive: reverting could discard repair_type distinctions.
    }
};
