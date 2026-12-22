<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformGameXpLog extends Model
{
    protected $table = 'platform_game_xp_logs';

    protected $fillable = [
        'user_id',
        'game_id',
        'session_id',
        'xp_type',
        'xp_amount',
        'badge_code',
    ];

    protected $casts = [
        'xp_amount' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(PlatformGame::class, 'game_id');
    }
}
