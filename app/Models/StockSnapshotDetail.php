<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockSnapshotDetail extends Model
{
    protected $table = 'stock_snapshot_details';

    protected $fillable = [
        'stock_snapshot_id',
        'purchase_order_detail_id',
        'item_id',
        'bucket',
        'quantity',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }

    public function snapshot(): BelongsTo
    {
        return $this->belongsTo(
            StockSnapshot::class,
            'stock_snapshot_id'
        );
    }

    public function purchaseOrderDetail(): BelongsTo
    {
        return $this->belongsTo(
            PurchaseOrderDetail::class,
            'purchase_order_detail_id'
        );
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(
            Item::class,
            'item_id'
        );
    }
}
