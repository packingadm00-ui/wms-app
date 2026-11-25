<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AllocationAudit extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'allocation_document_id',
        'action',
        'old_value',
        'new_value',
        'reason',
        'user_id',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function allocationDocument(): BelongsTo
    {
        return $this->belongsTo(AllocationDocument::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
