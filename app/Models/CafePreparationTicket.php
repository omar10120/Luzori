<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CafePreparationTicket extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_PREPARING = 'preparing';
    public const STATUS_READY = 'ready';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    protected $table = 'cafe_preparation_tickets';

    protected $fillable = [
        'cafe_order_id',
        'station_id',
        'branch_id',
        'status',
        'accepted_at',
        'started_at',
        'ready_at',
    ];

    protected $casts = [
        'accepted_at' => 'datetime',
        'started_at' => 'datetime',
        'ready_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(CafeOrder::class, 'cafe_order_id');
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(CafeKitchenStation::class, 'station_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(CafePreparationTicketItem::class, 'ticket_id');
    }
}
