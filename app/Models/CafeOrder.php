<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CafeOrder extends Model
{
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_RESERVED = 'reserved';
    public const STATUS_PAYMENT_PENDING = 'payment_pending';
    public const STATUS_PAID = 'paid';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_PREPARING = 'preparing';
    public const STATUS_READY = 'ready';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_REFUND_PENDING = 'refund_pending';
    public const STATUS_REFUNDED = 'refunded';

    public const PAYMENT_UNPAID = 'unpaid';
    public const PAYMENT_PENDING = 'pending';
    public const PAYMENT_PAID = 'paid';
    public const PAYMENT_PARTIALLY_REFUNDED = 'partially_refunded';
    public const PAYMENT_REFUNDED = 'refunded';

    public const TYPE_DINE_IN = 'dine_in';
    public const TYPE_TAKEAWAY = 'takeaway';

    protected $table = 'cafe_orders';

    protected $fillable = [
        'order_number',
        'branch_id',
        'customer_id',
        'cashier_id',
        'order_type',
        'status',
        'payment_status',
        'processing_status',
        'sale_id',
        'subtotal',
        'discount_total',
        'tax',
        'total',
        'idempotency_key',
        'notes',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'discount_total' => 'decimal:2',
        'tax' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(CenterUser::class, 'cashier_id');
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(CafeOrderItem::class, 'cafe_order_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(CafeOrderPayment::class, 'cafe_order_id');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(CafeStockReservation::class, 'cafe_order_id');
    }

    public function recipeSnapshots(): HasMany
    {
        return $this->hasMany(CafeOrderRecipeSnapshot::class, 'cafe_order_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(CafeOrderStatusHistory::class, 'cafe_order_id');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(CafeRefund::class, 'cafe_order_id');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(CafePreparationTicket::class, 'cafe_order_id');
    }

    public function isEditable(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_RESERVED], true);
    }

    public static function nextOrderNumber(): string
    {
        $max = static::withTrashed()
            ->pluck('order_number')
            ->map(function ($number) {
                if (preg_match('/^CO(\d+)$/i', (string) $number, $matches)) {
                    return (int) $matches[1];
                }
                return 0;
            })
            ->max();

        return 'CO' . (($max ?: 0) + 1);
    }
}
