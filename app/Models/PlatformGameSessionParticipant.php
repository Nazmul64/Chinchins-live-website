<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformGameSessionParticipant extends Model
{
    protected $table = 'platform_game_session_participants';

    protected $fillable = [
        'session_id',
        'user_id',
        'role',
        'status',
        'score',
        'xp_awarded',
        'is_winner',
        'joined_at',
        'left_at',
    ];

    protected $casts = [
        'score'      => 'integer',
        'xp_awarded' => 'integer',
        'is_winner'  => 'boolean',
        'joined_at'  => 'datetime',
        'left_at'    => 'datetime',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(PlatformGameSession::class, 'session_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
