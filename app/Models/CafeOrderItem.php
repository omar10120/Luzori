<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class CafeOrderItem extends Model
{
    protected $table = 'cafe_order_items';

    protected $fillable = [
        'cafe_order_id',
        'menu_item_id',
        'variant_id',
        'recipe_version_id',
        'item_name',
        'variant_name',
        'quantity',
        'unit_price',
        'discount',
        'tax',
        'line_total',
        'notes',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'discount' => 'decimal:2',
        'tax' => 'decimal:2',
        'line_total' => 'decimal:2',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(CafeOrder::class, 'cafe_order_id');
    }

    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(CafeMenuItem::class, 'menu_item_id');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(CafeMenuVariant::class, 'variant_id');
    }

    public function recipeVersion(): BelongsTo
    {
        return $this->belongsTo(CafeRecipeVersion::class, 'recipe_version_id');
    }

    public function modifiers(): HasMany
    {
        return $this->hasMany(CafeOrderItemModifier::class, 'cafe_order_item_id');
    }

    public function recipeSnapshots(): HasMany
    {
        return $this->hasMany(CafeOrderRecipeSnapshot::class, 'cafe_order_item_id');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(CafeStockReservation::class, 'cafe_order_item_id');
    }

    public function saleItems(): MorphMany
    {
        return $this->morphMany(SaleItem::class, 'itemable');
    }
}
