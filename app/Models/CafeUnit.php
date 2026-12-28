<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CafeUnit extends Model
{
    protected $table = 'cafe_units';

    protected $fillable = ['code', 'dimension'];

    public function conversionsFrom(): HasMany
    {
        return $this->hasMany(CafeUnitConversion::class, 'from_unit', 'code');
    }
}
