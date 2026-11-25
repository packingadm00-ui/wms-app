<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AllocationRuleDefault extends Model
{
    protected $fillable = [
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
}
