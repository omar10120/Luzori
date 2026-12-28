<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CafeCategory extends Model
{
    use SoftDeletes;

    protected $table = 'cafe_categories';

    protected $fillable = ['display_order', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
        'display_order' => 'integer',
    ];

    public function translations(): HasMany
    {
        return $this->hasMany(CafeCategoryTranslation::class, 'cafe_category_id');
    }

    public function menuItems(): HasMany
    {
        return $this->hasMany(CafeMenuItem::class, 'category_id');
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
