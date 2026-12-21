<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Keep legacy Issued values valid during conversion, then normalize them to Posted.
        DB::statement("ALTER TABLE delivery_notes MODIFY status ENUM('Draft','Posted','Issued','Void') NOT NULL DEFAULT 'Draft'");
        DB::table('delivery_notes')->where('status', 'Issued')->update(['status' => 'Posted']);
        DB::statement("ALTER TABLE delivery_notes MODIFY status ENUM('Draft','Posted','Void') NOT NULL DEFAULT 'Draft'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE delivery_notes MODIFY status ENUM('Draft','Posted','Issued','Void') NOT NULL DEFAULT 'Draft'");
        DB::table('delivery_notes')->where('status', 'Posted')->update(['status' => 'Issued']);
        DB::statement("ALTER TABLE delivery_notes MODIFY status ENUM('Draft','Issued','Void') NOT NULL DEFAULT 'Draft'");
    }
};
