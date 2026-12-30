<?php

namespace App\Models\MultiplayerGame;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InteractiveGame extends Model
{
    protected $table = 'games';

    protected $fillable = [
        'name', 'slug', 'category', 'thumbnail', 'description',
        'min_players', 'max_players', 'game_duration_seconds',
        'turn_duration_seconds', 'reconnection_timeout_seconds',
        'spectator_limit', 'is_enabled', 'show_in_flutter_app',
        'show_in_live_room', 'show_in_voice_room', 'rules',
    ];

    protected $casts = [
        'is_enabled'          => 'boolean',
        'show_in_flutter_app' => 'boolean',
        'show_in_live_room'   => 'boolean',
        'show_in_voice_room'  => 'boolean',
        'rules'               => 'array',
    ];

    public function modes(): HasMany
    {
        return $this->hasMany(GameMode::class, 'game_id');
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(GameRoom::class, 'game_id');
    }
}
