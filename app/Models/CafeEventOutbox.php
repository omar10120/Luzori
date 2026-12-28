<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CafeEventOutbox extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_PROCESSED = 'processed';
    public const STATUS_FAILED = 'failed';

    public const EVENT_KITCHEN_TICKETS_CREATE = 'kitchen.tickets.create';

    protected $table = 'cafe_event_outbox';

    protected $fillable = [
        'event_type',
        'aggregate_id',
        'payload',
        'status',
        'attempts',
        'last_error',
        'dedupe_key',
        'processed_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'attempts' => 'integer',
        'processed_at' => 'datetime',
    ];
}
