<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CafeBranchMenuSetting extends Model
{
    protected $table = 'cafe_branch_menu_settings';

    protected $fillable = [
        'branch_id',
        'menu_item_id',
        'selling_price',
        'is_active',
        'is_available',
        'suspended_until',
    ];

    protected $casts = [
        'selling_price' => 'decimal:2',
        'is_active' => 'boolean',
        'is_available' => 'boolean',
        'suspended_until' => 'datetime',
    ];

    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(CafeMenuItem::class, 'menu_item_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
