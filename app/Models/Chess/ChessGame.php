<?php

namespace App\Models\Chess;

use Illuminate\Database\Eloquent\Model;

class ChessGame extends Model
{
    protected $table = 'chess_games';

    protected $fillable = [
        'name', 'slug', 'thumbnail', 'description', 'default_difficulty',
        'show_in_flutter_app', 'show_in_live_room', 'status', 'settings',
    ];

    protected $casts = [
        'show_in_flutter_app' => 'boolean',
        'show_in_live_room'   => 'boolean',
        'settings'            => 'array',
    ];

    public static function getDefault(): self
    {
        return self::firstOrCreate(
            ['slug' => 'master-chess'],
            [
                'name'               => 'Master Chess',
                'thumbnail'          => 'games/chess/thumbnail.jpg',
                'default_difficulty' => 'medium',
                'status'             => 'active',
            ]
        );
    }
}
