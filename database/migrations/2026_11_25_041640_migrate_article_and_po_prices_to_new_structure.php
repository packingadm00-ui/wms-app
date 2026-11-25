<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | 1. Master Articles
        |--------------------------------------------------------------------------
        */

        Schema::table('articles', function (Blueprint $table) {
            if (! Schema::hasColumn('articles', 'fob')) {
                $table->decimal('fob', 15, 2)->default(0);
            }

            if (! Schema::hasColumn('articles', 'hpp')) {
                $table->decimal('hpp', 15, 2)->default(0);
            }

            if (! Schema::hasColumn('articles', 'ppn_percentage')) {
                $table->decimal('ppn_percentage', 5, 2)->default(0);
            }

            if (! Schema::hasColumn('articles', 'inc_ppn')) {
                $table->decimal('inc_ppn', 15, 2)->default(0);
            }
        });

        // Pindah nilai dari kolom lama ke kolom baru.
        DB::table('articles')->update([
            'fob' => DB::raw('`cost_cbd`'),
            'hpp' => DB::raw('`price_tag`'),
            'inc_ppn' => DB::raw('`price_tag`'),
            'ppn_percentage' => 0,
        ]);

        /*
        |--------------------------------------------------------------------------
        | 2. Purchase Order Details
        |--------------------------------------------------------------------------
        */

        Schema::table('purchase_order_details', function (Blueprint $table) {
            if (! Schema::hasColumn('purchase_order_details', 'fob')) {
                $table->decimal('fob', 15, 2)->default(0);
            }

            if (! Schema::hasColumn('purchase_order_details', 'hpp')) {
                $table->decimal('hpp', 15, 2)->default(0);
            }

            if (! Schema::hasColumn('purchase_order_details', 'ppn_percentage')) {
                $table->decimal('ppn_percentage', 5, 2)->default(0);
            }

            if (! Schema::hasColumn('purchase_order_details', 'inc_ppn')) {
                $table->decimal('inc_ppn', 15, 2)->default(0);
            }
        });

        // Pindah harga lama PO Detail.
        DB::table('purchase_order_details')->update([
            'fob' => DB::raw('`cost_cbd`'),
            'hpp' => DB::raw('`price_tag`'),
            'ppn_percentage' => 0,
            'inc_ppn' => DB::raw('`price_tag`'),
        ]);
    }

    public function down(): void
    {
        // Sengaja tidak menghapus kolom baru atau mengembalikan
        // data lama secara otomatis agar data harga tetap aman.
    }
};