<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CafeKitchenStation extends Model
{
    protected $table = 'cafe_kitchen_stations';

    protected $fillable = ['code', 'name', 'name_ar', 'is_active', 'display_order'];

    protected $casts = [
        'is_active' => 'boolean',
        'display_order' => 'integer',
    ];

    public function menuItems(): BelongsToMany
    {
        return $this->belongsToMany(
            CafeMenuItem::class,
            'cafe_menu_item_stations',
            'station_id',
            'menu_item_id'
        );
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(CafePreparationTicket::class, 'station_id');
    }

    public function localizedName(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        if ($locale === 'ar' && $this->name_ar) {
            return (string) $this->name_ar;
        }

        return (string) $this->name;
    }
}
