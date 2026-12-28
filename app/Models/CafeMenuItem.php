<?php

namespace App\Models;

use App\Traits\HasMediaTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;

class CafeMenuItem extends Model implements HasMedia
{
    use SoftDeletes, HasMediaTrait;

    protected $table = 'cafe_menu_items';

    protected $fillable = [
        'category_id',
        'sku',
        'base_price',
        'tax_mode',
        'prep_seconds',
        'is_active',
        'is_available',
        'display_order',
    ];

    protected $casts = [
        'base_price' => 'decimal:2',
        'prep_seconds' => 'integer',
        'is_active' => 'boolean',
        'is_available' => 'boolean',
        'display_order' => 'integer',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(CafeCategory::class, 'category_id');
    }

    public function translations(): HasMany
    {
        return $this->hasMany(CafeMenuItemTranslation::class, 'cafe_menu_item_id');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(CafeMenuVariant::class, 'menu_item_id')->orderBy('display_order');
    }

    public function modifierGroups(): BelongsToMany
    {
        return $this->belongsToMany(
            CafeModifierGroup::class,
            'cafe_menu_item_modifier_groups',
            'menu_item_id',
            'modifier_group_id'
        );
    }

    public function recipes(): HasMany
    {
        return $this->hasMany(CafeRecipe::class, 'menu_item_id');
    }

    public function stations(): BelongsToMany
    {
        return $this->belongsToMany(
            CafeKitchenStation::class,
            'cafe_menu_item_stations',
            'menu_item_id',
            'station_id'
        );
    }

    public function branchSettings(): HasMany
    {
        return $this->hasMany(CafeBranchMenuSetting::class, 'menu_item_id');
    }

    public function localizedName(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $match = $this->translations->firstWhere('locale', $locale)
            ?: $this->translations->firstWhere('locale', 'en')
            ?: $this->translations->first();

        return (string) ($match?->name ?? '');
    }

    public function localizedDescription(?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();
        $match = $this->translations->firstWhere('locale', $locale)
            ?: $this->translations->firstWhere('locale', 'en')
            ?: $this->translations->first();

        return $match?->description;
    }
}
