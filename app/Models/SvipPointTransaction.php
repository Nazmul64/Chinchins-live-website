<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SvipPointTransaction extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'source_type',
        'source_reference_id',
        'idempotency_key',
        'diamond_amount',
        'points_earned',
        'transaction_month',
        'created_at',
    ];

    protected $casts = [
        'diamond_amount' => 'float',
        'created_at'     => 'datetime',
    ];
}
