<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Article extends Model
{
    protected $fillable = [
        'article_no',
        'article_name_id',
        'brand_id',
        'gender',
        'fob',
        'hpp',
        'ppn_percentage',
        'inc_ppn',
        'first_registration_month',
        'first_registration_year',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'fob' => 'decimal:2',
            'hpp' => 'decimal:2',
            'ppn_percentage' => 'decimal:2',
            'inc_ppn' => 'decimal:2',
            'first_registration_year' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function articleName(): BelongsTo
    {
        return $this->belongsTo(ArticleName::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }
}
