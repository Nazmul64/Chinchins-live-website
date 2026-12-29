<?php

namespace App\Models\Ludo;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LudoInvitation extends Model
{
    protected $table = 'ludo_invitations';
    public $timestamps = false;

    protected $fillable = [
        'room_id', 'sender_id', 'receiver_id',
        'invitation_status', 'expires_at', 'created_at',
    ];

    protected $casts = [
        'room_id'     => 'integer',
        'sender_id'   => 'integer',
        'receiver_id' => 'integer',
        'expires_at'  => 'datetime',
        'created_at'  => 'datetime',
    ];

    public function room(): BelongsTo
    {
        return $this->belongsTo(LudoRoom::class, 'room_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }
}
