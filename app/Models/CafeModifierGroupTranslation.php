<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CafeModifierGroupTranslation extends Model
{
    public $timestamps = false;

    protected $table = 'cafe_modifier_group_translations';

    protected $fillable = ['cafe_modifier_group_id', 'locale', 'name'];
}
