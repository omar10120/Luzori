<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CafeMenuItemTranslation extends Model
{
    public $timestamps = false;

    protected $table = 'cafe_menu_item_translations';

    protected $fillable = ['cafe_menu_item_id', 'locale', 'name', 'description'];

    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(CafeMenuItem::class, 'cafe_menu_item_id');
    }
}
