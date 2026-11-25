<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductionScanLog extends Model
{
    protected $fillable = [
        'production_receipt_id',
        'item_id',
        'barcode',
        'quantity',
        'input_method',
        'input_by',
        'scanned_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'scanned_at' => 'datetime',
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

    public function inputBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'input_by');
    }
}
