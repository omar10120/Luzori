<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CafeRecipe extends Model
{
    protected $table = 'cafe_recipes';

    protected $fillable = ['menu_item_id', 'variant_id', 'recipe_key', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(CafeMenuItem::class, 'menu_item_id');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(CafeMenuVariant::class, 'variant_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(CafeRecipeVersion::class, 'recipe_id')->orderByDesc('version_no');
    }

    public function activeVersion(): HasOne
    {
        return $this->hasOne(CafeRecipeVersion::class, 'recipe_id')->where('status', 'active');
    }

    public static function keyFor(int $menuItemId, ?int $variantId): string
    {
        return $menuItemId . ':' . ($variantId ?: 'default');
    }
}
