<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryNoteDetail extends Model
{
    protected $fillable = ['delivery_note_id', 'delivery_detail_id', 'quantity'];
    protected function casts(): array { return ['quantity' => 'integer']; }
    public function note(): BelongsTo { return $this->belongsTo(DeliveryNote::class, 'delivery_note_id'); }
    public function deliveryDetail(): BelongsTo { return $this->belongsTo(DeliveryDetail::class); }
}
