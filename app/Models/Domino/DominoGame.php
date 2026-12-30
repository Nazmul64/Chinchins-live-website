<?php

namespace App\Models\Domino;

use Illuminate\Database\Eloquent\Model;

class DominoGame extends Model
{
    protected $table = 'domino_games';

    protected $fillable = [
        'name', 'slug', 'thumbnail', 'description', 'default_goal',
        'show_in_flutter_app', 'show_in_live_room', 'status', 'settings',
    ];

    protected $casts = [
        'default_goal'        => 'integer',
        'show_in_flutter_app' => 'boolean',
        'show_in_live_room'   => 'boolean',
        'settings'            => 'array',
    ];

    public static function getDefault(): self
    {
        return self::firstOrCreate(
            ['slug' => 'domino-block'],
            [
                'name'         => 'Domino Block',
                'thumbnail'    => 'games/domino/thumbnail.jpg',
                'default_goal' => 100,
                'status'       => 'active',
            ]
        );
    }
}
