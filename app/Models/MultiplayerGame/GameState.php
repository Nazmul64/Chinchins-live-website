<?php

namespace App\Models\MultiplayerGame;

use Illuminate\Database\Eloquent\Model;

class GameState extends Model
{
    protected $table = 'game_states';
    protected $fillable = ['session_id', 'board_state', 'version'];
    protected $casts = ['board_state' => 'array'];
}
