<?php

namespace App\Models\Uno;

use Illuminate\Database\Eloquent\Model;

class UnoGame extends Model
{
    protected $table = 'uno_games';

    protected $fillable = [
        'name', 'slug', 'thumbnail', 'description', 'target_score',
        'show_in_flutter_app', 'show_in_live_room', 'status', 'settings',
    ];

    protected $casts = [
        'target_score'        => 'integer',
        'show_in_flutter_app' => 'boolean',
        'show_in_live_room'   => 'boolean',
        'settings'            => 'array',
    ];

    public static function getDefault(): self
    {
        return self::firstOrCreate(
            ['slug' => 'uno-4-colors'],
            [
                'name'         => '4 Colors (UNO)',
                'thumbnail'    => 'games/uno/thumbnail.jpg',
                'target_score' => 250,
                'status'       => 'active',
            ]
        );
    }
}
