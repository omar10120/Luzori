<?php

namespace App\Models;

use App\Traits\CreatedAtTrait;
use App\Traits\UpdatedAtTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class StockIssue extends Model
{
    use HasFactory, CreatedAtTrait, UpdatedAtTrait, SoftDeletes;

    public const TYPE_DAMAGED = 'damaged';
    public const TYPE_CONSUMPTION = 'consumption';

    public const SOURCE_MAIN_STOCK = 'main_stock';
    public const SOURCE_BRANCH = 'branch';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_POSTED = 'posted';
    public const STATUS_REVERSED = 'reversed';

    protected $fillable = [
        'issue_number',
        'issue_type',
        'source_type',
        'branch_id',
        'issue_date',
        'status',
        'notes',
        'total_cost',
        'worker_id',
        'created_by',
        'posted_by',
        'posted_at',
        'reversed_by',
        'reversed_at',
        'cafe_order_id',
        'cafe_waste_reason',
        'approval_status',
    ];

    protected $casts = [
        'issue_date' => 'date',
        'posted_at' => 'datetime',
        'reversed_at' => 'datetime',
        'total_cost' => 'decimal:2',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(StockIssueItem::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function worker(): BelongsTo
    {
        return $this->belongsTo(Worker::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(CenterUser::class, 'created_by');
    }

    public function postedBy(): BelongsTo
    {
        return $this->belongsTo(CenterUser::class, 'posted_by');
    }

    public function reversedBy(): BelongsTo
    {
        return $this->belongsTo(CenterUser::class, 'reversed_by');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class, 'reference_id')
            ->where('reference_type', class_basename(static::class));
    }

    public static function nextIssueNumber(): string
    {
        $numbers = static::withTrashed()
            ->pluck('issue_number')
            ->map(function ($number) {
                if (preg_match('/^SI(\d+)$/i', (string) $number, $matches)) {
                    return (int) $matches[1];
                }
                return 0;
            });

        return 'SI' . (($numbers->max() ?: 0) + 1);
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isPosted(): bool
    {
        return $this->status === self::STATUS_POSTED;
    }

    public function isReversed(): bool
    {
        return $this->status === self::STATUS_REVERSED;
    }
}
