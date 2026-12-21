<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockLedgerEntry extends Model
{
    protected $fillable = [
        'allocation_detail_id', 'purchase_order_detail_id', 'item_id',
        'bucket', 'source_type', 'source_id', 'quantity', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return ['quantity' => 'integer'];
    }

    public function allocationDetail(): BelongsTo
    {
        return $this->belongsTo(AllocationDetail::class);
    }

    public function purchaseOrderDetail(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderDetail::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
