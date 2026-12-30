<?php

namespace App\Models\Snakes;

use Illuminate\Database\Eloquent\Model;

class SnakesGame extends Model
{
    protected $table = 'snakes_games';

    protected $fillable = [
        'name', 'slug', 'thumbnail', 'description', 'default_theme',
        'extra_turn_on_6', 'show_in_flutter_app', 'show_in_live_room',
        'status', 'settings',
    ];

    protected $casts = [
        'extra_turn_on_6'     => 'boolean',
        'show_in_flutter_app' => 'boolean',
        'show_in_live_room'   => 'boolean',
        'settings'            => 'array',
    ];

    public static function getDefault(): self
    {
        return self::firstOrCreate(
            ['slug' => 'snakes-and-ladders'],
            [
                'name'          => 'Snakes and Ladders',
                'thumbnail'     => 'games/snakes/thumbnail.jpg',
                'default_theme' => 'snakes',
                'status'        => 'active',
            ]
        );
    }
}
