<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CafeOrderRecipeSnapshot extends Model
{
    protected $table = 'cafe_order_recipe_snapshots';

    protected $fillable = [
        'cafe_order_id',
        'cafe_order_item_id',
        'product_id',
        'stock_unit',
        'quantity',
        'conversion_factor',
        'source',
        'unit_cost',
    ];

    protected $casts = [
        'quantity' => 'decimal:3',
        'conversion_factor' => 'decimal:8',
        'unit_cost' => 'decimal:4',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(CafeOrder::class, 'cafe_order_id');
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(CafeOrderItem::class, 'cafe_order_item_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
