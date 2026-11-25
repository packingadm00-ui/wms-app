<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('articles', function (Blueprint $table) {
            $table->id();

            $table->string('article_no', 50)->unique();

            $table->foreignId('article_name_id')
                ->constrained('article_names')
                ->restrictOnDelete();
            
            $table->foreignId('brand_id')
                ->constrained('brands')
                ->restrictOnDelete();
            
            $table->enum('gender', [
                'Men',
                'Women',
                'Kids'
            ]);
            
            $table->decimal('FOB', 15, 2)->default(0);
            $table->decimal('HPP', 15, 2)->default(0);
            $table->decimal('INC PPN', 15, 2)->default(0);

            $table->string('first_registration_month', 20);
            $table->unsignedSmallInteger('first_registration_year');

            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('articles');
    }
};
