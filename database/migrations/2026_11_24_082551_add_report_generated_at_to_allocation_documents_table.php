<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('allocation_documents', function (Blueprint $table) {
            $table->timestamp('report_generated_at')
                ->nullable()
                ->after('posted_at');
        });
    }

    public function down(): void
    {
        Schema::table('allocation_documents', function (Blueprint $table) {
            $table->dropColumn('report_generated_at');
        });
    }
};
