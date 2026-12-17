<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HostDailyStatistic extends Model
{
    use HasFactory;

    protected $table = 'host_daily_statistics';

    protected $fillable = [
        'host_id',
        'stat_date',
        'live_sessions_count',
        'live_seconds',
        'party_seconds',
        'valid_live_seconds',
        'gifts_received_coins',
        'host_earnings',
        'agency_commission',
        'attendance_met',
    ];

    protected $casts = [
        'stat_date'            => 'date',
        'live_sessions_count'  => 'integer',
        'live_seconds'         => 'integer',
        'party_seconds'        => 'integer',
        'valid_live_seconds'   => 'integer',
        'gifts_received_coins' => 'integer',
        'host_earnings'        => 'decimal:4',
        'agency_commission'    => 'decimal:4',
        'attendance_met'       => 'boolean',
    ];

    public function host(): BelongsTo
    {
        return $this->belongsTo(Host::class);
    }
}
