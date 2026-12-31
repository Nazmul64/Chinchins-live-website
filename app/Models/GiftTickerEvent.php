<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GiftTickerEvent extends Model
{
    protected $table = 'gift_ticker_events';

    protected $fillable = [
        'transaction_uuid',
        'request_id',
        'room_id',
        'event_type',
        'sender_id',
        'receiver_id',
        'gift_id',
        'quantity',
        'unit_price',
        'total_cost',
        'host_income',
        'platform_commission',
        'target_room_id',
        'status',
        'payload_json',
    ];

    protected $casts = [
        'quantity'            => 'integer',
        'unit_price'          => 'integer',
        'total_cost'          => 'integer',
        'host_income'         => 'integer',
        'platform_commission' => 'integer',
        'payload_json'        => 'array',
    ];

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }

    public function gift(): BelongsTo
    {
        return $this->belongsTo(Gift::class, 'gift_id');
    }
}
