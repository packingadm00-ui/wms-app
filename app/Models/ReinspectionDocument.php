<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReinspectionDocument extends Model
{
    protected $fillable = [
        'reinspection_no', 'request_date', 'status', 'requested_by',
        'completed_by', 'completed_at', 'notes',
    ];

    protected function casts(): array
    {
        return ['request_date' => 'date', 'completed_at' => 'datetime'];
    }

    public function details(): HasMany
    {
        return $this->hasMany(ReinspectionDetail::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }
}
