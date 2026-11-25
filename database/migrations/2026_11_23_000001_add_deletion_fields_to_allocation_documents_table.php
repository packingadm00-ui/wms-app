<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add the Deleted status without modifying the original migration.
        // This statement targets the MySQL ENUM used by allocation_documents.
        DB::statement("
            ALTER TABLE allocation_documents
            MODIFY status ENUM('Draft', 'Posted', 'Reversed', 'Deleted')
            NOT NULL DEFAULT 'Draft'
        ");

        Schema::table('allocation_documents', function (Blueprint $table) {
            $table->foreignId('deleted_by')
                ->nullable()
                ->after('reversal_reason')
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('deleted_at')
                ->nullable()
                ->after('deleted_by');

            $table->text('deletion_reason')
                ->nullable()
                ->after('deleted_at');

            $table->index('deleted_at');
        });
    }

    public function down(): void
    {
        // A rollback must not silently discard documents already marked Deleted.
        if (DB::table('allocation_documents')->where('status', 'Deleted')->exists()) {
            throw new RuntimeException(
                "Cannot roll back: allocation_documents contains Deleted records. "
                . "Restore or reclassify those records before rolling back this migration."
            );
        }

        Schema::table('allocation_documents', function (Blueprint $table) {
            $table->dropIndex(['deleted_at']);
            $table->dropConstrainedForeignId('deleted_by');
            $table->dropColumn(['deleted_at', 'deletion_reason']);
        });

        DB::statement("
            ALTER TABLE allocation_documents
            MODIFY status ENUM('Draft', 'Posted', 'Reversed')
            NOT NULL DEFAULT 'Draft'
        ");
    }
};
