<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CafeModifierRecipeItem extends Model
{
    protected $table = 'cafe_modifier_recipe_items';

    protected $fillable = [
        'modifier_id',
        'product_id',
        'quantity',
        'unit',
        'effect',
    ];

    protected $casts = [
        'quantity' => 'decimal:3',
    ];

    public const EFFECT_ADD = 'add';
    public const EFFECT_REMOVE = 'remove';
    public const EFFECT_REPLACE = 'replace';

    public function modifier(): BelongsTo
    {
        return $this->belongsTo(CafeModifier::class, 'modifier_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
