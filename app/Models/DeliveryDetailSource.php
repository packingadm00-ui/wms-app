<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryDetailSource extends Model
{
    protected $fillable = ['delivery_detail_id', 'allocation_detail_id', 'quantity'];
    protected function casts(): array { return ['quantity' => 'integer']; }
    public function deliveryDetail(): BelongsTo { return $this->belongsTo(DeliveryDetail::class); }
    public function allocationDetail(): BelongsTo { return $this->belongsTo(AllocationDetail::class); }
}
