<?php

namespace App\Models\MultiplayerGame;

use Illuminate\Database\Eloquent\Model;

class GameMove extends Model
{
    protected $table = 'game_moves';
    public $timestamps = false;
    protected $fillable = ['session_id', 'player_id', 'turn_number', 'move_type', 'input_payload', 'outcome_payload', 'idempotency_key', 'created_at'];
    protected $casts = ['input_payload' => 'array', 'outcome_payload' => 'array', 'created_at' => 'datetime'];
}
