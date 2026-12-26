<?php

namespace App\Models;

use App\Traits\CreatedAtTrait;
use App\Traits\HasMediaTrait;
use App\Traits\UpdatedAtTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\MediaLibrary\HasMedia;
use Spatie\Permission\Traits\HasRoles;

class Center extends Authenticatable implements HasMedia
{
    use HasApiTokens,
        HasFactory,
        Notifiable,
        HasRoles,
        CreatedAtTrait,
        UpdatedAtTrait,
        HasMediaTrait,
        SoftDeletes;

    protected $table = 'centers';
    protected $connection = 'central'; // Always use main database for centers table
    protected $fillable = [
        'name',
        'domain',
        'database',
        'business_type',
        'email',
        'country_code',
        'phone',
        'password',
        'currency',
        'status',
        'support_chat_enabled',
        'support_tickets_enabled',
        'reject_reason',
        'rate',
        'is_setup',
        'wallet',
        'bank_name',
        'admin_discount',
        'expire_date',
        'sms_request_package',
        'center_device_limit',
        'trusted_devices_enabled',
        'device_otp_extra_emails',
        // Supplier (MyFatoorah)
        'supplier_code',
        'supplier_email',
        'supplier_date',
        'is_supplier',
        'iban',
        'BankAccountHolderName',
        'BusinessName',
        'BankAccount',
        'BankId'



    ];
    protected $hidden = ['password'];

    protected $casts = [
        'business_type' => 'string',
        'wallet'        => 'decimal:2',
        'admin_discount' => 'decimal:2',
        'is_setup'      => 'boolean',
        'support_chat_enabled' => 'boolean',
        'support_tickets_enabled' => 'boolean',
        'expire_date'   => 'datetime',
        'supplier_date' => 'datetime',
        'is_supplier'   => 'boolean',
        'supplier_code' => 'integer',
        'sms_request_package' => 'integer',
        'center_device_limit' => 'integer',
        'trusted_devices_enabled' => 'boolean',
 
        
    ];

    protected static function booted(): void
    {
        $forget = function (Center $center) {
            \App\Services\CenterLookup::forgetCenter(
                $center,
                $center->getOriginal('domain'),
                $center->getOriginal('database')
            );
        };

        static::saved($forget);
        static::deleted($forget);
        static::restored($forget);
        static::forceDeleted($forget);
    }

    /**
     * Increment center wallet balance
     */
    public function incrementWallet(float $amount)
    {
        if ($amount <= 0) {
            return;
        }

        $this->update([
            'wallet' => ($this->wallet ?? 0) + $amount
        ]);
    }

    public function withdrawalRequests()
    {
        return $this->hasMany(CenterWithdrawalRequest::class, 'center_id');
    }

    public function fcmTokens()
    {
        return $this->morphMany(CentralFcmToken::class, 'tokenable');
    }

    public function notifications()
    {
        return $this->morphToMany(AppNotification::class, 'notifiable', 'notifiables', 'notifiable_id', 'notification_id')
            ->withPivot('is_read', 'id')
            ->withTimestamps();
    }

    public function setPasswordAttribute($value)
    {
        if (!empty($value)) {
            $this->attributes['password'] = bcrypt($value);
        }
    }

    public function globalCategories(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(GlobalCategory::class, 'center_global_category');
    }

    public function favoritedByUsers()
    {
        return $this->belongsToMany(AppUser::class, 'favorite_centers', 'center_id', 'user_id')
            ->withTimestamps();
    }

    public function favorites()
    {
        return $this->hasMany(FavoriteCenter::class, 'center_id');
    }

    public function reviews()
    {
        return $this->hasMany(CenterReview::class, 'center_id');
    }

    public function reviewedByUsers()
    {
        return $this->belongsToMany(AppUser::class, 'center_reviews', 'center_id', 'user_id')
            ->withPivot('rating', 'comment')
            ->withTimestamps();
    }
}
