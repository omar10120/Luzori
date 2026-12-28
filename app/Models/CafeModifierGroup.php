<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CafeModifierGroup extends Model
{
    protected $table = 'cafe_modifier_groups';

    protected $fillable = ['min_select', 'max_select', 'is_required', 'is_active'];

    protected $casts = [
        'min_select' => 'integer',
        'max_select' => 'integer',
        'is_required' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function translations(): HasMany
    {
        return $this->hasMany(CafeModifierGroupTranslation::class, 'cafe_modifier_group_id');
    }

    public function modifiers(): HasMany
    {
        return $this->hasMany(CafeModifier::class, 'group_id')->orderBy('display_order');
    }

    public function menuItems(): BelongsToMany
    {
        return $this->belongsToMany(
            CafeMenuItem::class,
            'cafe_menu_item_modifier_groups',
            'modifier_group_id',
            'menu_item_id'
        );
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
