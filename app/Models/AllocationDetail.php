<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AllocationDetail extends Model
{
    protected $fillable = [
        'allocation_document_id',
        'purchase_order_detail_id',
        'item_id',
        'quantity',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }

    public function allocationDocument(): BelongsTo
    {
        return $this->belongsTo(AllocationDocument::class);
    }

    public function purchaseOrderDetail(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderDetail::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function inspectionDetail(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(InspectionDetail::class);
    }

    public function sources(): HasMany
    {
        return $this->hasMany(AllocationSource::class);
    }
}
