<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CafeBranchVariantSetting extends Model
{
    protected $table = 'cafe_branch_variant_settings';

    protected $fillable = ['branch_id', 'variant_id', 'selling_price', 'is_available'];

    protected $casts = [
        'selling_price' => 'decimal:2',
        'is_available' => 'boolean',
    ];

    public function variant(): BelongsTo
    {
        return $this->belongsTo(CafeMenuVariant::class, 'variant_id');
    }
}
