<?php

namespace App\Models\Snakes;

use Illuminate\Database\Eloquent\Model;

class SnakesMatch extends Model
{
    protected $table = 'snakes_matches';

    protected $fillable = [
        'match_code', 'theme_mode', 'opponent_mode', 'player_count',
        'live_room_id', 'host_user_id', 'winner_name', 'winner_slot',
        'total_rolls', 'ladders_climbed', 'snakes_bitten',
        'status', 'started_at', 'finished_at',
    ];

    protected $casts = [
        'player_count'    => 'integer',
        'host_user_id'    => 'integer',
        'winner_slot'     => 'integer',
        'total_rolls'     => 'integer',
        'ladders_climbed' => 'integer',
        'snakes_bitten'   => 'integer',
        'started_at'      => 'datetime',
        'finished_at'     => 'datetime',
    ];
}
