<?php

namespace App\Models\TicTacToe;

use Illuminate\Database\Eloquent\Model;

class TicTacToeMatch extends Model
{
    protected $table = 'tic_tac_toe_matches';

    protected $fillable = [
        'match_code',
        'host_user_id',
        'live_room_id',
        'mode',
        'opponent_mode',
        'board_size',
        'win_length',
        'player1_name',
        'player2_name',
        'player1_wins',
        'player2_wins',
        'draws',
        'total_rounds',
        'winner_name',
        'duration_seconds',
        'status',
        'started_at',
        'ended_at',
    ];

    protected $casts = [
        'board_size' => 'integer',
        'win_length' => 'integer',
        'player1_wins' => 'integer',
        'player2_wins' => 'integer',
        'draws' => 'integer',
        'total_rounds' => 'integer',
        'duration_seconds' => 'integer',
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
    ];
}
