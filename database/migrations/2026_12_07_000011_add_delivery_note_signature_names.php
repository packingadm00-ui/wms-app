<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('delivery_notes', function (Blueprint $table) {
            $table->string('signature_expedition', 150)->nullable();
            $table->string('signature_created_by', 150)->nullable();
            $table->string('signature_released_by', 150)->nullable();
            $table->string('signature_received_by', 150)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('delivery_notes', function (Blueprint $table) {
            $table->dropColumn([
                'signature_expedition', 'signature_created_by',
                'signature_released_by', 'signature_received_by',
            ]);
        });
    }
};
