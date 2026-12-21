<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryDocument extends Model
{
    protected $fillable = [
        'delivery_number', 'delivery_date', 'customer_id', 'customer_address_id',
        'vehicle_id', 'driver_name', 'notes', 'status', 'created_by', 'posted_by',
        'posted_at', 'reversed_by', 'reversed_at', 'reversal_reason',
    ];

    protected function casts(): array
    {
        return [
            'delivery_date' => 'date',
            'posted_at' => 'datetime',
            'reversed_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function customerAddress(): BelongsTo { return $this->belongsTo(CustomerAddress::class); }
    public function vehicle(): BelongsTo { return $this->belongsTo(Vehicle::class); }
    public function createdBy(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function postedBy(): BelongsTo { return $this->belongsTo(User::class, 'posted_by'); }
    public function reversedBy(): BelongsTo { return $this->belongsTo(User::class, 'reversed_by'); }
    public function details(): HasMany { return $this->hasMany(DeliveryDetail::class); }
    public function deliveryNotes(): HasMany { return $this->hasMany(DeliveryNote::class, 'delivery_document_id'); }

    public function getTotalQuantityAttribute(): int
    {
        return (int) $this->details->sum('quantity');
    }

    public function getTotalHppAttribute(): float
    {
        return (float) $this->details->sum(fn ($detail) => (float) $detail->quantity * (float) $detail->hpp);
    }

    public function getTotalIncPpnAttribute(): float
    {
        return (float) $this->details->sum(fn ($detail) => (float) $detail->quantity * (float) $detail->inc_ppn);
    }
}
