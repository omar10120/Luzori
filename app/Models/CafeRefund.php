<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CafeRefund extends Model
{
    public const TYPE_FULL = 'full';
    public const TYPE_PARTIAL = 'partial';

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    public const INVENTORY_RESTORED = 'restored';
    public const INVENTORY_NOT_RESTORED = 'not_restored';
    public const INVENTORY_WASTED = 'wasted';

    protected $table = 'cafe_refunds';

    protected $fillable = [
        'cafe_order_id',
        'sale_id',
        'type',
        'status',
        'amount',
        'inventory_decision',
        'requested_by',
        'approved_by',
        'approved_at',
        'reason',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'approved_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(CafeOrder::class, 'cafe_order_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(CafeRefundItem::class, 'cafe_refund_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(CafeRefundPayment::class, 'cafe_refund_id');
    }
}
