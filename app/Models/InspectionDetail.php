<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InspectionDetail extends Model
{
    protected $fillable = [
        'inspection_document_id',
        'allocation_detail_id',
        'bongkar_qty',
        'b_grade_qty',
        'inspect_100_qty',
        'remark',
    ];

    protected function casts(): array
    {
        return [
            'bongkar_qty' => 'integer',
            'b_grade_qty' => 'integer',
            'inspect_100_qty' => 'integer',
        ];
    }

    public function inspectionDocument(): BelongsTo
    {
        return $this->belongsTo(InspectionDocument::class);
    }

    public function allocationDetail(): BelongsTo
    {
        return $this->belongsTo(AllocationDetail::class);
    }

    /**
     * PASS is not stored independently; it is derived from the original
     * Allocation Detail quantity minus all non-PASS inspection quantities.
     */
    public function getPassQtyAttribute(): int
    {
        $allocationQuantity = (int) ($this->allocationDetail?->quantity ?? 0);

        return max(0, $allocationQuantity
            - (int) $this->bongkar_qty
            - (int) $this->b_grade_qty
            - (int) $this->inspect_100_qty);
    }

    public function getRepairQtyAttribute(): int
    {
        return (int) $this->bongkar_qty
            + (int) $this->b_grade_qty
            + (int) $this->inspect_100_qty;
    }
}
