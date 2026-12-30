<?php

namespace App\Models\Uno;

use Illuminate\Database\Eloquent\Model;

class UnoMatch extends Model
{
    protected $table = 'uno_matches';

    protected $fillable = [
        'match_code', 'player_count', 'player1_id', 'player1_name',
        'winner_name', 'winner_slot', 'final_score', 'rounds_played',
        'total_turns', 'status', 'started_at', 'finished_at',
    ];

    protected $casts = [
        'player_count'  => 'integer',
        'player1_id'    => 'integer',
        'winner_slot'   => 'integer',
        'final_score'   => 'integer',
        'rounds_played' => 'integer',
        'total_turns'   => 'integer',
        'started_at'    => 'datetime',
        'finished_at'   => 'datetime',
    ];
}
