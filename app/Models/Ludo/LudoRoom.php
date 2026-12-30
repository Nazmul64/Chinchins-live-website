<?php

namespace App\Models\Ludo;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LudoRoom extends Model
{
    protected $table = 'ludo_rooms';

    protected $fillable = [
        'room_code', 'host_id', 'live_room_id', 'game_id',
        'room_type', 'game_mode', 'max_players', 'current_players',
        'is_locked', 'turn_timer_seconds',
        'status', 'started_at', 'finished_at',
    ];

    protected $casts = [
        'host_id'            => 'integer',
        'game_id'            => 'integer',
        'max_players'        => 'integer',
        'current_players'    => 'integer',
        'is_locked'          => 'boolean',
        'turn_timer_seconds' => 'integer',
        'started_at'         => 'datetime',
        'finished_at'        => 'datetime',
    ];

    public function game(): BelongsTo
    {
        return $this->belongsTo(LudoGame::class, 'game_id');
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class, 'host_id');
    }

    public function players(): HasMany
    {
        return $this->hasMany(LudoPlayer::class, 'room_id')->orderBy('player_order');
    }

    public function matches(): HasMany
    {
        return $this->hasMany(LudoMatch::class, 'room_id')->orderByDesc('match_number');
    }

    public function activeMatch(): HasOne
    {
        return $this->hasOne(LudoMatch::class, 'room_id')->latestOfMany('id');
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(LudoInvitation::class, 'room_id');
    }
}
