<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            ALTER TABLE production_receipt_details
            MODIFY input_method ENUM('Scan', 'Manual', 'Mixed')
            NOT NULL DEFAULT 'Scan'
        ");
    }

    public function down(): void
    {
        DB::statement("
            ALTER TABLE production_receipt_details
            MODIFY input_method ENUM('Scan', 'Manual')
            NOT NULL DEFAULT 'Scan'
        ");
    }
};
