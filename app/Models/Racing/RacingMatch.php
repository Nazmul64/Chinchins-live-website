<?php

namespace App\Models\Racing;

use Illuminate\Database\Eloquent\Model;

class RacingMatch extends Model
{
    protected $table = 'racing_matches';

    protected $fillable = [
        'match_code',
        'host_user_id',
        'live_room_id',
        'track_key',
        'track_name',
        'laps',
        'player_name',
        'finish_position',
        'race_time_ms',
        'best_lap_ms',
        'top_speed_kmh',
        'turbos_collected',
        'cup_points',
        'status',
        'started_at',
        'ended_at',
    ];

    protected $casts = [
        'laps'             => 'integer',
        'finish_position'  => 'integer',
        'race_time_ms'     => 'integer',
        'best_lap_ms'      => 'integer',
        'top_speed_kmh'    => 'integer',
        'turbos_collected' => 'integer',
        'cup_points'       => 'integer',
        'started_at'       => 'datetime',
        'ended_at'         => 'datetime',
    ];
}
