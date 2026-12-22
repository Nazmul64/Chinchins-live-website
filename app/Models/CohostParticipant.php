<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CohostParticipant extends Model
{
    use HasFactory;

    protected $fillable = [
        'cohost_session_id',
        'user_id',
        'role',
        'connection_status',
        'is_muted',
        'is_camera_off',
        'joined_at',
        'left_at',
    ];

    protected $casts = [
        'is_muted'      => 'boolean',
        'is_camera_off' => 'boolean',
        'joined_at'     => 'datetime',
        'left_at'       => 'datetime',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(CohostSession::class, 'cohost_session_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
