<?php

namespace App\Models\MultiplayerGame;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GameSpectator extends Model
{
    protected $table = 'game_spectators';
    public $timestamps = false;
    protected $fillable = ['room_id', 'user_id', 'requested_join', 'joined_at', 'left_at'];
    protected $casts = ['requested_join' => 'boolean', 'joined_at' => 'datetime', 'left_at' => 'datetime'];

    public function user(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
}
