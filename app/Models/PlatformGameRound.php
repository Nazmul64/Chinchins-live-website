<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformGameRound extends Model
{
    use HasFactory;

    protected $fillable = [
        'round_ref',
        'user_id',
        'game_key',
        'live_stream_id',
        'bet_coins',
        'win_coins',
        'multiplier',
        'result_summary',
        'result_payload',
        'balance_after',
    ];

    protected $casts = [
        'bet_coins'      => 'integer',
        'win_coins'      => 'integer',
        'multiplier'     => 'decimal:2',
        'result_payload' => 'array',
        'balance_after'  => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(PlatformGame::class, 'game_key', 'slug');
    }
}
