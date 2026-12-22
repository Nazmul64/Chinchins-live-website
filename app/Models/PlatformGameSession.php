<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlatformGameSession extends Model
{
    protected $table = 'platform_game_sessions';

    protected $fillable = [
        'session_uid',
        'game_id',
        'live_room_id',
        'host_id',
        'gameplay_mode',
        'max_participants',
        'status',
        'state_payload',
        'final_result',
        'started_at',
        'completed_at',
        'expires_at',
    ];

    protected $casts = [
        'state_payload'    => 'array',
        'final_result'     => 'array',
        'max_participants' => 'integer',
        'started_at'       => 'datetime',
        'completed_at'     => 'datetime',
        'expires_at'       => 'datetime',
    ];

    public function game(): BelongsTo
    {
        return $this->belongsTo(PlatformGame::class, 'game_id');
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class, 'host_id');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(PlatformGameSessionParticipant::class, 'session_id');
    }
}
