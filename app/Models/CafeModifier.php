<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CafeModifier extends Model
{
    protected $table = 'cafe_modifiers';

    protected $fillable = ['group_id', 'price', 'is_available', 'display_order'];

    protected $casts = [
        'price' => 'decimal:2',
        'is_available' => 'boolean',
        'display_order' => 'integer',
    ];

    public function group(): BelongsTo
    {
        return $this->belongsTo(CafeModifierGroup::class, 'group_id');
    }

    public function translations(): HasMany
    {
        return $this->hasMany(CafeModifierTranslation::class, 'cafe_modifier_id');
    }

    public function recipeItems(): HasMany
    {
        return $this->hasMany(CafeModifierRecipeItem::class, 'modifier_id');
    }

    public function localizedName(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $match = $this->translations->firstWhere('locale', $locale)
            ?: $this->translations->firstWhere('locale', 'en')
            ?: $this->translations->first();

        return (string) ($match?->name ?? '');
    }
}
