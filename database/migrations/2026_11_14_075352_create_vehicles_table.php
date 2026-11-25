<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();

            $table->string('vehicle_code', 50)->unique();
            $table->string('plate_number', 20)->unique();

            $table->string('vehicle_type', 50);

            $table->enum('ownership_type', [
                'company',
                'vendor',
            ]);

            $table->string('vendor_name', 150)->nullable();

            $table->decimal('capacity', 12, 2)->nullable();

            $table->string('capacity_unit', 30)->nullable();

            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
