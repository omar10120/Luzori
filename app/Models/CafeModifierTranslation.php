<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CafeModifierTranslation extends Model
{
    public $timestamps = false;

    protected $table = 'cafe_modifier_translations';

    protected $fillable = ['cafe_modifier_id', 'locale', 'name'];
}
