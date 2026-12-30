<?php

namespace App\Models\MultiplayerGame;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GameInvitation extends Model
{
    protected $table = 'game_invitations';
    protected $fillable = ['room_id', 'sender_id', 'receiver_id', 'seat_number', 'status', 'expires_at'];
    protected $casts = ['expires_at' => 'datetime'];

    public function sender(): BelongsTo { return $this->belongsTo(User::class, 'sender_id'); }
    public function receiver(): BelongsTo { return $this->belongsTo(User::class, 'receiver_id'); }
    public function room(): BelongsTo { return $this->belongsTo(GameRoom::class, 'room_id'); }
}
