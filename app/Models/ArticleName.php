<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ArticleName extends Model
{
    protected $fillable = [
        'article_name',
        'first_registration_month',
        'first_registration_year',
        'description',
        'is_active',
    ];
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }
    public function colours(): HasMany
    {
        return $this->hasMany(ArticleColour::class);
    }
}
