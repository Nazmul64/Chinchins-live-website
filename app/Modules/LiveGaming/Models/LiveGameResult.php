<?php

namespace App\Modules\LiveGaming\Models;

use Illuminate\Database\Eloquent\Model;

class LiveGameResult extends Model
{
    protected $table = 'live_game_results';

    protected $fillable = [
        'session_id',
        'winner_user_id',
        'winner_name',
        'rankings_json',
        'duration_seconds',
    ];

    protected $casts = [
        'rankings_json'    => 'array',
        'duration_seconds' => 'integer',
    ];
}
