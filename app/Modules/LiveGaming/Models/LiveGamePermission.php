<?php

namespace App\Modules\LiveGaming\Models;

use Illuminate\Database\Eloquent\Model;

class LiveGamePermission extends Model
{
    protected $table = 'live_game_permissions';

    protected $fillable = [
        'session_id',
        'user_id',
        'can_play',
        'can_speak',
        'can_publish_video',
        'can_send_gift',
        'can_chat',
        'can_invite',
    ];

    protected $casts = [
        'can_play'          => 'boolean',
        'can_speak'         => 'boolean',
        'can_publish_video' => 'boolean',
        'can_send_gift'     => 'boolean',
        'can_chat'          => 'boolean',
        'can_invite'        => 'boolean',
    ];
}
