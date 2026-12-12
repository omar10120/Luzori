<?php

namespace App\Models;

use App\Traits\CreatedAtTrait;
use App\Traits\HasMediaTrait;
use App\Traits\UpdatedAtTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;

class Worker extends Model implements HasMedia
{
    use HasFactory, CreatedAtTrait, UpdatedAtTrait, HasMediaTrait, SoftDeletes;

    protected $table = 'workers';
    protected $fillable = [
        'name',
        'email',
        'percentage',
        'country_code',
        'phone',
        'has_commission',
        'is_professional',
        'branch_id',
        'shift_id',
        'is_center_user',
        'salary',
        'visa_start_date',
        'visa_end_date',    
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(WorkerService::class);
    }

    public function vacations(): HasMany
    {
        return $this->hasMany(Vacation::class);
    }

    public function getInitialsAttribute(): string
    {
        $name = trim((string) $this->name);
        if ($name === '') {
            return '?';
        }

        $parts = preg_split('/\s+/', $name) ?: [];
        if (count($parts) === 1) {
            return mb_strtoupper(mb_substr($parts[0], 0, 2));
        }

        return mb_strtoupper(
            mb_substr($parts[0], 0, 1) . mb_substr($parts[count($parts) - 1], 0, 1)
        );
    }

    /**
     * Calendar-safe avatar: own Worker media only (no auth/center fallbacks).
     */
    public function getAvatarUrlAttribute(): ?string
    {
        try {
            $url = $this->getFirstMediaUrl(class_basename($this));
            return $url !== '' ? $url : null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
