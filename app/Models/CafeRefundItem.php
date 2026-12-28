<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CafeRefundItem extends Model
{
    protected $table = 'cafe_refund_items';

    protected $fillable = [
        'cafe_refund_id',
        'cafe_order_item_id',
        'quantity',
        'amount',
        'inventory_decision',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'amount' => 'decimal:2',
    ];

    public function refund(): BelongsTo
    {
        return $this->belongsTo(CafeRefund::class, 'cafe_refund_id');
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(CafeOrderItem::class, 'cafe_order_item_id');
    }
}
