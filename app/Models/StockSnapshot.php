<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockSnapshot extends Model
{
    protected $table = 'stock_snapshots';

    protected $fillable = [
        'snapshot_date',
        'snapshot_time',
        'type',
        'notes',
        'created_by',
    ];

    protected function casts(): array 
    {
        return [
            'snapshot_date' => 'date',
        ];
    }

    public function details(): HasMany
    {
        return $this->hasMany(
            StockSnapshotDetail::class,
            'stock_snapshot_id'
        );
    }
    
    public function creator(): BelongsTo{
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }
}