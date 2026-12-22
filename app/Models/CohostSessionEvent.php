<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CohostSessionEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_uuid',
        'cohost_session_id',
        'live_stream_id',
        'actor_user_id',
        'event_type',
        'payload',
    ];

    protected $casts = [
        'payload' => 'array',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(CohostSession::class, 'cohost_session_id');
    }
}
