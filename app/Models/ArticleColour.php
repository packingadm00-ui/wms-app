<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ArticleColour extends Model
{
    protected $fillable = [
        'article_name_id',
        'colour_name',
        'colour_code',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function articleName(): BelongsTo
    {
        return $this->belongsTo(ArticleName::class);
    }
    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }
}
