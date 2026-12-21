<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryDetail extends Model
{
    protected $fillable = [
        'delivery_document_id', 'purchase_order_detail_id', 'item_id', 'quantity',
        'hpp', 'ppn_percentage', 'inc_ppn',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'hpp' => 'decimal:2',
            'ppn_percentage' => 'decimal:2',
            'inc_ppn' => 'decimal:2',
        ];
    }

    public function document(): BelongsTo { return $this->belongsTo(DeliveryDocument::class, 'delivery_document_id'); }
    public function purchaseOrderDetail(): BelongsTo { return $this->belongsTo(PurchaseOrderDetail::class); }
    public function item(): BelongsTo { return $this->belongsTo(Item::class); }
    public function sources(): HasMany { return $this->hasMany(DeliveryDetailSource::class); }

    public function getAmountHppAttribute(): float { return (float) $this->quantity * (float) $this->hpp; }
    public function getAmountIncPpnAttribute(): float { return (float) $this->quantity * (float) $this->inc_ppn; }
}
