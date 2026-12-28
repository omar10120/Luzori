<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CafeOrderStatusHistory extends Model
{
    protected $table = 'cafe_order_status_histories';

    protected $fillable = [
        'cafe_order_id',
        'from_status',
        'to_status',
        'actor_id',
        'note',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(CafeOrder::class, 'cafe_order_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(CenterUser::class, 'actor_id');
    }
}
