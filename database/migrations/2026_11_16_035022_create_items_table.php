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
        Schema::create('items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('article_id')
                ->constrained('articles')
                ->restrictOnDelete();

            $table->foreignId('article_colour_id')
                ->constrained('article_colours')
                ->restrictOnDelete();

            $table->string('size', 10);

            $table->string('item_code', 100)->unique();

            $table->boolean('is_active')->default(true);

            $table->unique(
                ['article_id', 'article_colour_id', 'size'],
                'article_colour_size_unique'
            );

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
