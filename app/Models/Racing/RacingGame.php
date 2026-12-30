<?php

namespace App\Models\Racing;

use Illuminate\Database\Eloquent\Model;

class RacingGame extends Model
{
    protected $table = 'racing_games';

    protected $fillable = [
        'name',
        'slug',
        'default_track',
        'default_laps',
        'total_cars',
        'difficulty',
        'entry_fee',
        'winner_reward',
        'is_active',
        'show_in_live_room',
        'show_in_voice_room',
    ];

    protected $casts = [
        'default_laps'       => 'integer',
        'total_cars'         => 'integer',
        'entry_fee'          => 'integer',
        'winner_reward'      => 'integer',
        'is_active'          => 'boolean',
        'show_in_live_room'  => 'boolean',
        'show_in_voice_room' => 'boolean',
    ];
}
