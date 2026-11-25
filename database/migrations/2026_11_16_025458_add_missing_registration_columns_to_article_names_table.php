
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('article_names', function (Blueprint $table) {
            if (!Schema::hasColumn('article_names', 'first_registration_month')) {
                $table->string('first_registration_month', 20)
                    ->nullable()
                    ->after('article_name');
            }

            if (!Schema::hasColumn('article_names', 'first_registration_year')) {
                $table->unsignedSmallInteger('first_registration_year')
                    ->nullable()
                    ->after('first_registration_month');
            }
        });
    }

    public function down(): void
    {
        // Kolom tidak dihapus agar data tetap aman.
    }
};
