<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AllocationDocument extends Model
{
    protected $fillable = [
        'allocation_number',
        'allocation_date',
        'status',
        'notes',
        'created_by',
        'posted_by',
        'posted_at',
        'reversed_by',
        'reversed_at',
        'reversal_reason',
        'deleted_by',
        'deleted_at',
        'deletion_reason',
    ];

    protected function casts(): array
    {
        return [
            'allocation_date' => 'date',
            'posted_at' => 'datetime',
            'reversed_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function postedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    public function reversedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reversed_by');
    }

    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function details(): HasMany
    {
        return $this->hasMany(AllocationDetail::class);
    }

    public function inspectionDocument(): HasOne
    {
        return $this->hasOne(InspectionDocument::class);
    }

    public function rules(): HasMany
    {
        return $this->hasMany(AllocationDocumentRule::class);
    }

    public function audits(): HasMany
    {
        return $this->hasMany(AllocationAudit::class);
    }

    public function selectedPurchaseOrders(): BelongsToMany
    {
        return $this->belongsToMany(
            PurchaseOrder::class,
            'allocation_document_purchase_orders'
        )->withTimestamps();
    }
}
