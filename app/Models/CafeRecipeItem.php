<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CafeRecipeItem extends Model
{
    protected $table = 'cafe_recipe_items';

    protected $fillable = [
        'recipe_version_id',
        'product_id',
        'quantity',
        'unit',
        'is_optional',
    ];

    protected $casts = [
        'quantity' => 'decimal:3',
        'is_optional' => 'boolean',
    ];

    public function version(): BelongsTo
    {
        return $this->belongsTo(CafeRecipeVersion::class, 'recipe_version_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
