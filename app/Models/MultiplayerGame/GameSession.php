<?php

namespace App\Models\MultiplayerGame;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GameSession extends Model
{
    protected $table = 'game_sessions';

    protected $fillable = [
        'room_id', 'session_number', 'current_turn_player_id', 'turn_number',
        'status', 'winner_user_id', 'winner_team_id', 'last_idempotency_key',
        'started_at', 'paused_at', 'finished_at',
    ];

    protected $casts = [
        'started_at'  => 'datetime',
        'paused_at'   => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function room(): BelongsTo { return $this->belongsTo(GameRoom::class, 'room_id'); }
    public function state() { return $this->hasOne(GameState::class, 'session_id'); }
    public function scores() { return $this->hasMany(GameScore::class, 'session_id'); }
    public function results() { return $this->hasMany(GameResult::class, 'session_id')->orderBy('final_rank'); }
    public function winner(): BelongsTo { return $this->belongsTo(User::class, 'winner_user_id'); }
}
