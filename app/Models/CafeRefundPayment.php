<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CafeRefundPayment extends Model
{
    protected $table = 'cafe_refund_payments';

    protected $fillable = [
        'cafe_refund_id',
        'cafe_order_payment_id',
        'amount',
        'confirmation_reference',
        'status',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function refund(): BelongsTo
    {
        return $this->belongsTo(CafeRefund::class, 'cafe_refund_id');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(CafeOrderPayment::class, 'cafe_order_payment_id');
    }
}
