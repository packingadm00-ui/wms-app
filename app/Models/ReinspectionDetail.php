<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReinspectionDetail extends Model
{
    protected $fillable = [
        'reinspection_document_id', 'allocation_detail_id',
        'requested_qty', 'pass_qty', 'remark',
    ];

    protected function casts(): array
    {
        return ['requested_qty' => 'integer', 'pass_qty' => 'integer'];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(ReinspectionDocument::class, 'reinspection_document_id');
    }

    public function allocationDetail(): BelongsTo
    {
        return $this->belongsTo(AllocationDetail::class);
    }
}
