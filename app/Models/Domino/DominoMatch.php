<?php

namespace App\Models\Domino;

use Illuminate\Database\Eloquent\Model;

class DominoMatch extends Model
{
    protected $table = 'domino_matches';

    protected $fillable = [
        'match_code', 'player_count', 'goal_points', 'player1_id', 'player1_name',
        'winner_name', 'winner_slot', 'final_score', 'rounds_played',
        'status', 'started_at', 'finished_at',
    ];

    protected $casts = [
        'player_count'  => 'integer',
        'goal_points'   => 'integer',
        'player1_id'    => 'integer',
        'winner_slot'   => 'integer',
        'final_score'   => 'integer',
        'rounds_played' => 'integer',
        'started_at'    => 'datetime',
        'finished_at'   => 'datetime',
    ];
}
