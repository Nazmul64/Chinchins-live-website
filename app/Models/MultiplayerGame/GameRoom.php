<?php

namespace App\Models\MultiplayerGame;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class GameRoom extends Model
{
    protected $table = 'game_rooms';

    protected $fillable = [
        'room_code', 'game_id', 'game_mode_id', 'host_id',
        'context_type', 'context_room_id', 'mode_key',
        'max_players', 'status', 'started_at', 'finished_at',
    ];

    protected $casts = ['started_at' => 'datetime', 'finished_at' => 'datetime'];

    public function game(): BelongsTo { return $this->belongsTo(InteractiveGame::class, 'game_id'); }
    public function host(): BelongsTo { return $this->belongsTo(User::class, 'host_id'); }
    public function teams(): HasMany { return $this->hasMany(GameTeam::class, 'room_id'); }
    public function players(): HasMany { return $this->hasMany(GamePlayer::class, 'room_id')->orderBy('seat_number'); }
    public function spectators(): HasMany { return $this->hasMany(GameSpectator::class, 'room_id')->whereNull('left_at'); }
    public function invitations(): HasMany { return $this->hasMany(GameInvitation::class, 'room_id'); }
    public function activeSession(): HasOne { return $this->hasOne(GameSession::class, 'room_id')->latestOfMany('id'); }
}
