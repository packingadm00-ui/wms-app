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
        Schema::create('article_colours', function (Blueprint $table) {
            $table->id();

            $table->foreignId('article_name_id')
                ->constrained('article_names')
                ->restrictOnDelete();
            
            $table->string('colour_name', 100);
            $table->string('colour_code', 30);

            $table->boolean('is_active')->default(true);

            $table->unique(
                 ['article_name_id', 'colour_code'],
                'article_name_colour_code_unique'
            );
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('article_colours');
    }
};
