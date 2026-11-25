<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrderDetail extends Model
{
    protected $fillable = [
        'purchase_order_id',
        'item_id',
        'quantity',
        'fob',
        'hpp',
        'ppn_percentage',
        'inc_ppn',
        'unit_price',

        // Kolom lama dipertahankan sementara
        'cost_cbd',
        'price_tag',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'fob' => 'decimal:2',
        'hpp' => 'decimal:2',
        'ppn_percentage' => 'decimal:2',
        'inc_ppn' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'cost_cbd' => 'decimal:2',
        'price_tag' => 'decimal:2',
    ];

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function allocationDetails(): HasMany
    {
        return $this->hasMany(AllocationDetail::class);
    }

    public function etdScheduleDetails(): HasMany
    {
        return $this->hasMany(
            PoEtdScheduleDetail::class,
            'item_id',
            'item_id'
        )->whereHas('etdSchedule', function ($query) {
            $query->whereColumn(
                'po_etd_schedules.purchase_order_id',
                'purchase_order_details.purchase_order_id'
            );
        });
    }
}
