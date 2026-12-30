<?php

namespace App\Models\TicTacToe;

use Illuminate\Database\Eloquent\Model;

class TicTacToeGame extends Model
{
    protected $table = 'tic_tac_toe_games';

    protected $fillable = [
        'name',
        'slug',
        'default_mode',
        'default_board_size',
        'default_win_length',
        'match_duration_seconds',
        'entry_fee',
        'winner_reward',
        'is_active',
        'show_in_live_room',
        'show_in_voice_room',
    ];

    protected $casts = [
        'default_board_size' => 'integer',
        'default_win_length' => 'integer',
        'match_duration_seconds' => 'integer',
        'entry_fee' => 'integer',
        'winner_reward' => 'integer',
        'is_active' => 'boolean',
        'show_in_live_room' => 'boolean',
        'show_in_voice_room' => 'boolean',
    ];
}
