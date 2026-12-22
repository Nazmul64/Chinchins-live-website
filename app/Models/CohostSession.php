<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CohostSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'live_stream_id',
        'host_a_id',
        'host_b_id',
        'rtc_provider',
        'rtc_room_name',
        'status',
        'started_at',
        'ended_at',
        'ended_by',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'ended_at'   => 'datetime',
    ];

    public function liveStream(): BelongsTo
    {
        return $this->belongsTo(LiveStream::class, 'live_stream_id');
    }

    public function hostA(): BelongsTo
    {
        return $this->belongsTo(User::class, 'host_a_id');
    }

    public function hostB(): BelongsTo
    {
        return $this->belongsTo(User::class, 'host_b_id');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(CohostParticipant::class, 'cohost_session_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(CohostSessionEvent::class, 'cohost_session_id');
    }
}
