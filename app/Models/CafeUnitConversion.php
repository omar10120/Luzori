<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CafeUnitConversion extends Model
{
    protected $table = 'cafe_unit_conversions';

    protected $fillable = ['from_unit', 'to_unit', 'factor'];

    protected $casts = [
        'factor' => 'decimal:8',
    ];
}
