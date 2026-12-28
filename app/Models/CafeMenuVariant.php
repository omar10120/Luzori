<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CafeMenuVariant extends Model
{
    protected $table = 'cafe_menu_variants';

    protected $fillable = [
        'menu_item_id',
        'code',
        'price',
        'is_available',
        'prep_seconds',
        'display_order',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_available' => 'boolean',
        'prep_seconds' => 'integer',
        'display_order' => 'integer',
    ];

    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(CafeMenuItem::class, 'menu_item_id');
    }

    public function branchSettings(): HasMany
    {
        return $this->hasMany(CafeBranchVariantSetting::class, 'variant_id');
    }
}
