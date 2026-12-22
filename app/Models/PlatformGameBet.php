<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformGameBet extends Model
{
    use HasFactory;

    protected $fillable = [
        'bet_ref',
        'game_id',
        'user_id',
        'live_stream_id',
        'bet_coins',
        'multiplier',
        'win_coins',
        'net_profit_coins',
        'result_status',
        'result_payload',
        'balance_after',
    ];

    protected $casts = [
        'bet_coins'        => 'integer',
        'multiplier'       => 'decimal:2',
        'win_coins'        => 'integer',
        'net_profit_coins' => 'integer',
        'result_payload'   => 'array',
        'balance_after'    => 'integer',
    ];

    public function game(): BelongsTo
    {
        return $this->belongsTo(PlatformGame::class, 'game_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
