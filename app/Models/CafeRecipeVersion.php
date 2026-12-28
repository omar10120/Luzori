<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CafeRecipeVersion extends Model
{
    protected $table = 'cafe_recipe_versions';

    protected $fillable = [
        'recipe_id',
        'version_no',
        'status',
        'effective_from',
        'effective_to',
    ];

    protected $casts = [
        'version_no' => 'integer',
        'effective_from' => 'datetime',
        'effective_to' => 'datetime',
    ];

    public const STATUS_DRAFT = 'draft';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_RETIRED = 'retired';

    public function recipe(): BelongsTo
    {
        return $this->belongsTo(CafeRecipe::class, 'recipe_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(CafeRecipeItem::class, 'recipe_version_id');
    }
}
