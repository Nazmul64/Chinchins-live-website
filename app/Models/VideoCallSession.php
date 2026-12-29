<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VideoCallSession extends Model
{
    use HasFactory;

    protected $table = 'video_call_sessions';

    public const STATUS_CONNECTING = 'connecting';
    public const STATUS_ACTIVE     = 'active';
    public const STATUS_COMPLETED  = 'completed';

    protected $fillable = [
        'call_request_id',
        'caller_id',
        'receiver_id',
        'room_id',
        'status',
        'duration',
        'ended_reason',
        'started_at',
        'ended_at',
    ];

    protected $casts = [
        'duration'   => 'integer',
        'started_at' => 'datetime',
        'ended_at'   => 'datetime',
    ];

    public function callRequest(): BelongsTo
    {
        return $this->belongsTo(VideoCallRequest::class, 'call_request_id');
    }

    public function caller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'caller_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }
}
