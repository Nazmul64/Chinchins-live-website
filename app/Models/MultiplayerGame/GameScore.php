<?php

namespace App\Models\MultiplayerGame;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GameScore extends Model
{
    protected $table = 'game_scores';
    protected $fillable = ['session_id', 'player_id', 'team_id', 'score', 'coins_pocketed', 'queen_covered', 'fouls'];
    protected $casts = ['queen_covered' => 'boolean'];
}
