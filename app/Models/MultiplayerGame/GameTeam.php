<?php

namespace App\Models\MultiplayerGame;

use Illuminate\Database\Eloquent\Model;

class GameTeam extends Model
{
    protected $table = 'game_teams';
    protected $fillable = ['room_id', 'team_code', 'team_name', 'coin_color', 'score'];
}
