<?php

namespace App\Modules\LiveGaming\Models;

use App\Models\PlatformGame;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LiveGameSession extends Model
{
    protected $table = 'live_game_sessions';

    protected $fillable = [
        'session_uid',
        'live_room_id',
        'game_id',
        'game_type',
        'game_mode',
        'session_status',
        'host_id',
        'host_is_playing',
        'max_players',
        'current_players',
        'rtc_provider',
        'rtc_room_name',
        'settings_json',
        'started_at',
        'finished_at',
    ];

    protected $casts = [
        'host_is_playing' => 'boolean',
        'max_players'     => 'integer',
        'current_players' => 'integer',
        'settings_json'   => 'array',
        'started_at'      => 'datetime',
        'finished_at'     => 'datetime',
    ];

    public function game(): BelongsTo
    {
        return $this->belongsTo(PlatformGame::class, 'game_id');
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class, 'host_id');
    }

    public function players(): HasMany
    {
        return $this->hasMany(LiveGamePlayer::class, 'session_id')->orderBy('seat_number');
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(LiveGameInvitation::class, 'session_id');
    }

    public function permissions(): HasMany
    {
        return $this->hasMany(LiveGamePermission::class, 'session_id');
    }

    public function result(): HasOne
    {
        return $this->hasOne(LiveGameResult::class, 'session_id');
    }
}
