<?php

namespace App\Models\EightBall;

use Illuminate\Database\Eloquent\Model;

class EightBallGame extends Model
{
    protected $table = 'eight_ball_games';

    protected $fillable = [
        'name', 'slug', 'thumbnail', 'description',
        'default_view_mode', 'default_table_theme',
        'enable_practice', 'enable_vs_cpu', 'enable_2p_local', 'enable_online_multiplayer',
        'show_in_flutter_app', 'show_in_live_room', 'status', 'settings',
    ];

    protected $casts = [
        'enable_practice'           => 'boolean',
        'enable_vs_cpu'             => 'boolean',
        'enable_2p_local'           => 'boolean',
        'enable_online_multiplayer' => 'boolean',
        'show_in_flutter_app'       => 'boolean',
        'show_in_live_room'         => 'boolean',
        'settings'                  => 'array',
    ];

    public static function getDefault(): self
    {
        return self::firstOrCreate(
            ['slug' => '8-ball-pool'],
            [
                'name'                => '8 Ball Pool 3D',
                'thumbnail'           => 'games/8ball/thumbnail.webp',
                'description'         => 'Realistic 3D & 2D 8-Ball Pool with cue-ball spin, power meter, Practice, Vs CPU & 2P modes.',
                'default_view_mode'   => '3d',
                'default_table_theme' => 'blue',
                'status'              => 'active',
            ]
        );
    }
}
