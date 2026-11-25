<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerAddress extends Model
{
    protected $fillable = [
        'customer_id',
        'address_name',
        'recipient_name',
        'phone',
        'address',
        'city',
        'province',
        'postal_code',
        'is_default',
        'is_active',
    ];

    protected static function booted(): void
    {
        static::saving(function (CustomerAddress $address) {
            if ($address->is_default) {
                $query = static::where(
                    'customer_id',
                    $address->customer_id
                );

            if ($address->exists) {
                $query->where('id', '!=', $address->id);
            }

            $query->update([
                'is_default' => false,
            ]);
            }
        });
    }   

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }
}
