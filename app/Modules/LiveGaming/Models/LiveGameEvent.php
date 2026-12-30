<?php

namespace App\Modules\LiveGaming\Models;

use Illuminate\Database\Eloquent\Model;

class LiveGameEvent extends Model
{
    protected $table = 'live_game_events';

    protected $fillable = [
        'session_id',
        'live_room_id',
        'user_id',
        'event_type',
        'payload',
    ];

    protected $casts = [
        'payload' => 'array',
    ];
}
