<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PoEtdSchedule extends Model
{
    protected $fillable = [
        'purchase_order_id',
        'article_id',
        'article_colour_id',
        'slot_name',
        'etd_date',
        'quantity',
    ];

    protected function casts(): array
    {
        return [
            'etd_date' => 'date',
            'quantity' => 'integer',
        ];
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function articleColour(): BelongsTo
    {
        return $this->belongsTo(ArticleColour::class);
    }

    public function details(): HasMany
    {
        return $this->hasMany(
            PoEtdScheduleDetail::class,
            'po_etd_schedule_id'
        );
    }
}
