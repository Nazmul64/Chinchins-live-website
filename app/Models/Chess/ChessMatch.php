<?php

namespace App\Models\Chess;

use Illuminate\Database\Eloquent\Model;

class ChessMatch extends Model
{
    protected $table = 'chess_matches';

    protected $fillable = [
        'match_code', 'mode', 'difficulty', 'live_room_id',
        'white_user_id', 'white_name', 'black_name',
        'winner_side', 'end_reason', 'total_moves',
        'white_seconds', 'black_seconds', 'score',
        'status', 'started_at', 'finished_at',
    ];

    protected $casts = [
        'white_user_id' => 'integer',
        'total_moves'   => 'integer',
        'white_seconds' => 'integer',
        'black_seconds' => 'integer',
        'score'         => 'integer',
        'started_at'    => 'datetime',
        'finished_at'   => 'datetime',
    ];
}
