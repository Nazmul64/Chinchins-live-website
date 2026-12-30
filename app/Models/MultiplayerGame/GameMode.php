<?php

namespace App\Models\MultiplayerGame;

use Illuminate\Database\Eloquent\Model;

class GameMode extends Model
{
    protected $table = 'game_modes';
    protected $fillable = ['game_id', 'mode_key', 'name', 'player_count', 'is_team_mode', 'is_active', 'config'];
    protected $casts = ['is_team_mode' => 'boolean', 'is_active' => 'boolean', 'config' => 'array'];
}
