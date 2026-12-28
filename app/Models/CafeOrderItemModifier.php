<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CafeOrderItemModifier extends Model
{
    protected $table = 'cafe_order_item_modifiers';

    protected $fillable = [
        'cafe_order_item_id',
        'modifier_id',
        'modifier_name',
        'price',
        'quantity',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'quantity' => 'integer',
    ];

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(CafeOrderItem::class, 'cafe_order_item_id');
    }

    public function modifier(): BelongsTo
    {
        return $this->belongsTo(CafeModifier::class, 'modifier_id');
    }
}
