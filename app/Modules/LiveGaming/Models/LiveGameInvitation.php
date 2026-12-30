<?php

namespace App\Modules\LiveGaming\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LiveGameInvitation extends Model
{
    protected $table = 'live_game_invitations';

    protected $fillable = [
        'session_id',
        'host_id',
        'invited_user_id',
        'seat_number',
        'invitation_status',
        'expires_at',
        'accepted_at',
    ];

    protected $casts = [
        'seat_number' => 'integer',
        'expires_at'  => 'datetime',
        'accepted_at' => 'datetime',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(LiveGameSession::class, 'session_id');
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class, 'host_id');
    }

    public function invitedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_user_id');
    }
}
