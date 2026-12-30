<?php

namespace App\Models\MultiplayerGame;

use Illuminate\Database\Eloquent\Model;

class GameEventLog extends Model
{
    protected $table = 'game_events';
    public $timestamps = false;
    protected $fillable = ['room_id', 'session_id', 'actor_user_id', 'event_name', 'payload', 'created_at'];
    protected $casts = ['payload' => 'array', 'created_at' => 'datetime'];
}
