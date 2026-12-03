<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReportSetting extends Model
{
    protected $fillable = [
        'staff_show_price_percentage',
        'staff_price_percentage',
        'staff_show_total_tips',
        'staff_show_tips_percentage',
        'staff_tips_percentage',
        'tips_show_total',
        'tips_show_percentage',
        'tips_percentage',
    ];

    protected $casts = [
        'staff_show_price_percentage' => 'boolean',
        'staff_price_percentage' => 'decimal:2',
        'staff_show_total_tips' => 'boolean',
        'staff_show_tips_percentage' => 'boolean',
        'staff_tips_percentage' => 'decimal:2',
        'tips_show_total' => 'boolean',
        'tips_show_percentage' => 'boolean',
        'tips_percentage' => 'decimal:2',

    ];
}