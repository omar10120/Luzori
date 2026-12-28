<?php

namespace App\Models;

use App\Traits\BumpsDashboardCache;
use App\Traits\CreatedAtTrait;
use App\Traits\UpdatedAtTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Sale extends Model
{
    use CreatedAtTrait, UpdatedAtTrait, SoftDeletes, BumpsDashboardCache;

    public const VAT_RATE = 0.05;

    protected $table = 'sales';
    protected $fillable = [
        'subtotal', 'tax', 'tip', 'total',
        'worker_id', 'client_id', 'branch_id', 'created_by',
    ];

    protected $casts = [
        'subtotal'   => 'decimal:2',
        'tax'        => 'decimal:2',
        'tip'        => 'decimal:2',
        'total'      => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public function worker(): BelongsTo            { return $this->belongsTo(Worker::class); }
    public function client(): BelongsTo            { return $this->belongsTo(User::class, 'client_id'); }
    public function branch(): BelongsTo            { return $this->belongsTo(Branch::class); }
    public function created_by_user(): BelongsTo   { return $this->belongsTo(User::class, 'created_by'); }
    public function saleItems(): HasMany           { return $this->hasMany(SaleItem::class); }
    public function bookings(): HasMany            { return $this->hasMany(Booking::class); }
    public function buyProducts(): HasMany         { return $this->hasMany(BuyProduct::class); }
    public function tips(): HasMany                { return $this->hasMany(SaleTip::class); }
    public function cafeOrder()                    { return $this->hasOne(CafeOrder::class, 'sale_id'); }

    public static function splitInclusiveVat(float $inclusive): array
    {
        $inclusive = round($inclusive, 2);
        $vat = round($inclusive * self::VAT_RATE, 2);

        return [
            'subtotal'  => round($inclusive - $vat, 2),
            'vat'       => $vat,
            'inclusive' => $inclusive,
        ];
    }

    public function inclusiveAmount(): float
    {
        return round((float) $this->total - (float) ($this->tip ?? 0), 2);
    }

    public function vatBreakdown(): array
    {
        return self::splitInclusiveVat($this->inclusiveAmount());
    }

    public function totalTip(): float
    {
        if ($this->relationLoaded('tips') && $this->tips->isNotEmpty()) {
            return round((float) $this->tips->sum('tip'), 2);
        }
        return (float) ($this->tip ?? 0);
    }

    /**
     * Cascade soft-deletes / restores to sale_tips.
     */
    protected static function booted(): void
    {
        static::deleting(function (Sale $sale) {
            if (! $sale->isForceDeleting()) {
                $sale->tips()->delete();
            }
        });

        static::restoring(function (Sale $sale) {
            $sale->tips()->withTrashed()->restore();
        });
    }
}