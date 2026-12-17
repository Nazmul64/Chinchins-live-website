<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HostLiveSession extends Model
{
    use HasFactory;

    protected $table = 'host_live_sessions';

    protected $fillable = [
        'host_id',
        'user_id',
        'session_type',
        'external_session_id',
        'started_at',
        'ended_at',
        'duration_seconds',
        'valid_duration_seconds',
        'viewer_peak',
        'gifts_coins',
        'status',
        'device_fingerprint',
        'ip_address',
    ];

    protected $casts = [
        'started_at'             => 'datetime',
        'ended_at'               => 'datetime',
        'duration_seconds'       => 'integer',
        'valid_duration_seconds' => 'integer',
        'viewer_peak'            => 'integer',
        'gifts_coins'            => 'integer',
    ];

    public function host(): BelongsTo
    {
        return $this->belongsTo(Host::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
