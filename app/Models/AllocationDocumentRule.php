<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AllocationDocumentRule extends Model
{
    protected $fillable = [
        'allocation_document_id',
        'priority_order',
        'po_category',
        'target_percentage',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'priority_order' => 'integer',
            'target_percentage' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function allocationDocument(): BelongsTo
    {
        return $this->belongsTo(AllocationDocument::class);
    }
}
