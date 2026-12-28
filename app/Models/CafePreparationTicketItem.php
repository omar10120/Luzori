<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CafePreparationTicketItem extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_PREPARING = 'preparing';
    public const STATUS_READY = 'ready';
    public const STATUS_CANCELLED = 'cancelled';

    protected $table = 'cafe_preparation_ticket_items';

    protected $fillable = [
        'ticket_id',
        'cafe_order_item_id',
        'status',
        'quantity',
        'notes',
        'remake_count',
        'ready_at',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'remake_count' => 'integer',
        'ready_at' => 'datetime',
    ];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(CafePreparationTicket::class, 'ticket_id');
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(CafeOrderItem::class, 'cafe_order_item_id');
    }

    public function preparationStarted(): bool
    {
        return in_array($this->status, [self::STATUS_PREPARING, self::STATUS_READY], true);
    }
}
