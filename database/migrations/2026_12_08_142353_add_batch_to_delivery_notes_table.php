<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    
    public function up(): void
    {
        Schema::table('delivery_notes', function (Blueprint $table) {
            if (!Schema::hasColumn('delivery_notes', 'batch')) {
                $table->string('batch', 50)
                    ->nullable()
                    ->after('vehicle_id');
            }
        });

        $indexExists = collect(
            DB::select("SHOW INDEX FROM delivery_notes")
        )->contains(function ($index) {
            return $index->Key_name === 'delivery_notes_batch_report_idx';
        });

        if (!$indexExists) {
            Schema::table('delivery_notes', function (Blueprint $table) {
                $table->index(
                    ['note_date', 'vehicle_id', 'batch', 'status'],
                    'delivery_notes_batch_report_idx'
                );
            });
        }
    }


    public function down(): void
    {
        Schema::table('delivery_notes', function (Blueprint $table) {
            $table->dropIndex('delivery_notes_batch_report_idx');
            $table->dropColumn('batch');
        });
    }
};
