<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryNote extends Model
{
    protected $fillable = [
        'note_number', 'delivery_document_id', 'note_date', 'customer_id',
        'customer_address_id', 'customer_name', 'recipient_name', 'recipient_phone',
        'delivery_address', 'delivery_city', 'delivery_province',
        'vehicle_id', 'batch', 'driver_name', 'notes', 'status', 'size_code',
        'signature_expedition', 'signature_created_by', 'signature_released_by', 'signature_received_by','signature_approved_by',
        'created_by', 'issued_by', 'issued_at', 'voided_by', 'voided_at', 'void_reason',
    ];

    protected function casts(): array
    {
        return ['note_date' => 'date', 'issued_at' => 'datetime', 'voided_at' => 'datetime'];
    }

    public function delivery(): BelongsTo { return $this->belongsTo(DeliveryDocument::class, 'delivery_document_id'); }
    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function customerAddress(): BelongsTo { return $this->belongsTo(CustomerAddress::class); }
    public function vehicle(): BelongsTo { return $this->belongsTo(Vehicle::class); }
    public function details(): HasMany { return $this->hasMany(DeliveryNoteDetail::class); }
    public function createdBy(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function issuedBy(): BelongsTo { return $this->belongsTo(User::class, 'issued_by'); }

    public function getTotalQuantityAttribute(): int { return (int) $this->details->sum('quantity'); }
}
