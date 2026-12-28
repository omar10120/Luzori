<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CafeBranchModifierSetting extends Model
{
    protected $table = 'cafe_branch_modifier_settings';

    protected $fillable = ['branch_id', 'modifier_id', 'selling_price', 'is_available'];

    protected $casts = [
        'selling_price' => 'decimal:2',
        'is_available' => 'boolean',
    ];

    public function modifier(): BelongsTo
    {
        return $this->belongsTo(CafeModifier::class, 'modifier_id');
    }
}
