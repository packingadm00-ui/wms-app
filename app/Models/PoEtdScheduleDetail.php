<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\AllocationDetail;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PoEtdScheduleDetail extends Model
{
    protected $fillable = [
        'po_etd_schedule_id',
        'item_id',
        'quantity',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }

    public function etdSchedule(): BelongsTo
    {
        return $this->belongsTo(PoEtdSchedule::class, 'po_etd_schedule_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
    public function allocationDetails(): HasMany
    {
        return $this->hasMany(
            AllocationDetail::class,
            'po_etd_schedule_detail_id'
        );
    }
}
