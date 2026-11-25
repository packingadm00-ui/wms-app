<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductionReceiptDetail extends Model
{
    protected $fillable = [
        'production_receipt_id',
        'item_id',
        'quantity',
        'input_method',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }

    public function productionReceipt(): BelongsTo
    {
        return $this->belongsTo(ProductionReceipt::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function allocationSources(): HasMany
    {
        return $this->hasMany(AllocationSource::class);
    }
}
