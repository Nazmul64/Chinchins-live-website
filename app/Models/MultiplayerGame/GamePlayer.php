<?php

namespace App\Models\MultiplayerGame;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GamePlayer extends Model
{
    protected $table = 'game_players';

    protected $fillable = [
        'room_id', 'team_id', 'user_id', 'seat_number', 'coin_color',
        'seat_status', 'is_ready', 'is_mic_muted', 'connection_status',
        'joined_at', 'disconnected_at',
    ];

    protected $casts = [
        'is_ready'        => 'boolean',
        'is_mic_muted'    => 'boolean',
        'joined_at'       => 'datetime',
        'disconnected_at' => 'datetime',
    ];

    public function user(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
    public function team(): BelongsTo { return $this->belongsTo(GameTeam::class, 'team_id'); }
    public function room(): BelongsTo { return $this->belongsTo(GameRoom::class, 'room_id'); }
}
