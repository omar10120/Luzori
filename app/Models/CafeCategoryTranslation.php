<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CafeCategoryTranslation extends Model
{
    public $timestamps = false;

    protected $table = 'cafe_category_translations';

    protected $fillable = ['cafe_category_id', 'locale', 'name'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(CafeCategory::class, 'cafe_category_id');
    }
}
