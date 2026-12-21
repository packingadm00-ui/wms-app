<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InspectionDocument extends Model
{
    protected $fillable = [
        'allocation_document_id',
        'inspection_date',
        'status',
        'inspected_by',
        'completed_by',
        'completed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'inspection_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    public function allocationDocument(): BelongsTo
    {
        return $this->belongsTo(AllocationDocument::class);
    }

    public function inspectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspected_by');
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function details(): HasMany
    {
        return $this->hasMany(InspectionDetail::class);
    }
}
