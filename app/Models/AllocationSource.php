<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AllocationSource extends Model
{
    protected $fillable = [
        'allocation_detail_id',
        'production_receipt_detail_id',
        'quantity',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }

    public function allocationDetail(): BelongsTo
    {
        return $this->belongsTo(AllocationDetail::class);
    }

    public function productionReceiptDetail(): BelongsTo
    {
        return $this->belongsTo(ProductionReceiptDetail::class);
    }
}
