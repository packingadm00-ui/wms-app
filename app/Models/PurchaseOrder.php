<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;


class PurchaseOrder extends Model
{
    protected $fillable = [
        'po_number',
        'customer_id',
        'order_month',
        'order_year',
        'po_date',
        'etd',
        'po_category',
        'customer_address_id',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'order_year' => 'integer',
            'po_date' => 'date',
            'etd' => 'date',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function customerAddress(): BelongsTo
    {
        return $this->belongsTo(CustomerAddress::class);
    }

    public function details(): HasMany
    {
        return $this->hasMany(PurchaseOrderDetail::class);
    }
   
    public function etdSchedules(): HasMany
    {
        return $this->hasMany(PoEtdSchedule::class);
    }

    public function allocationDocuments(): BelongsToMany
    {
        return $this->belongsToMany(
            AllocationDocument::class,
            'allocation_document_purchase_orders'
        )->withTimestamps();
    }   
}
    