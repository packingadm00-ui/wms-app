<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('production_scan_logs', function (Blueprint $table) {
            $table->string('barcode', 100)
                ->nullable()
                ->after('item_id');
        });
    }

    public function down(): void
    {
        Schema::table('production_scan_logs', function (Blueprint $table) {
            $table->dropColumn('barcode');
        });
    }
};