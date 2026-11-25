<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductionReceipt extends Model
{
    protected $fillable = [
        'receipt_number',
        'production_date',
        'hour_period',
        'line_name',
        'lori_number',
        'location_id',
        'received_by',
        'notes',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'production_date' => 'date',
        ];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function details(): HasMany
    {
        return $this->hasMany(ProductionReceiptDetail::class);
    }
    public function scanLogs(): HasMany
    {
        return $this->hasMany(ProductionScanLog::class);
    }
}
