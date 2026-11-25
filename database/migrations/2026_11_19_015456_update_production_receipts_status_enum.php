<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            ALTER TABLE production_receipts
            MODIFY status ENUM('Draft', 'Posted', 'Closed', 'Cancelled')
            NOT NULL DEFAULT 'Draft'
        ");
    }

    public function down(): void
    {
        DB::statement("
            ALTER TABLE production_receipts
            MODIFY status ENUM('Draft', 'Posted')
            NOT NULL DEFAULT 'Draft'
        ");
    }
};
