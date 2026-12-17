<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Host extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'hosts';

    protected $fillable = [
        'user_id',
        'host_code',
        'host_type',
        'agency_id',
        'commission_config_id',
        'custom_host_percentage',
        'recruitment_source',
        'status',
        'host_level',
        'daily_min_hours',
        'monthly_target_hours',
        'monthly_target_coins',
        'total_live_seconds',
        'total_party_seconds',
        'total_live_sessions',
        'total_received_gifts_coins',
        'joined_at',
        'approved_by',
        'approved_at',
        'suspension_reason',
    ];

    protected $casts = [
        'custom_host_percentage'     => 'decimal:2',
        'host_level'                 => 'integer',
        'daily_min_hours'            => 'decimal:2',
        'monthly_target_hours'       => 'decimal:2',
        'monthly_target_coins'       => 'integer',
        'total_live_seconds'         => 'integer',
        'total_party_seconds'        => 'integer',
        'total_live_sessions'        => 'integer',
        'total_received_gifts_coins' => 'integer',
        'joined_at'                  => 'datetime',
        'approved_at'                => 'datetime',
    ];

    protected $appends = [
        'is_independent',
        'is_agency_host',
        'total_live_hours',
    ];

    public static function generateUniqueCode(): string
    {
        do {
            $code = 'HOST-' . random_int(100000, 999999);
        } while (static::withTrashed()->where('host_code', $code)->exists());

        return $code;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }

    public function commissionConfig(): BelongsTo
    {
        return $this->belongsTo(CommissionConfig::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function earnings(): HasMany
    {
        return $this->hasMany(HostEarning::class, 'host_id');
    }

    public function bonuses(): HasMany
    {
        return $this->hasMany(HostBonus::class, 'host_id');
    }

    public function liveSessions(): HasMany
    {
        return $this->hasMany(HostLiveSession::class, 'host_id');
    }

    public function dailyStatistics(): HasMany
    {
        return $this->hasMany(HostDailyStatistic::class, 'host_id');
    }

    public function agencyHistories(): HasMany
    {
        return $this->hasMany(HostAgencyHistory::class, 'host_id');
    }

    public function wallet(): HostAgencyWallet
    {
        return HostAgencyWallet::firstOrCreate(
            ['owner_type' => 'host', 'owner_id' => $this->id, 'currency' => 'BDT'],
            ['available_balance' => 0, 'pending_balance' => 0, 'locked_balance' => 0]
        );
    }

    public function withdrawals(): HasMany
    {
        return $this->hasMany(HostAgencyWithdrawal::class, 'owner_id')->where('owner_type', 'host');
    }

    public function getIsIndependentAttribute(): bool
    {
        return $this->host_type === 'independent' || $this->agency_id === null;
    }

    public function getIsAgencyHostAttribute(): bool
    {
        return $this->host_type === 'agency' && $this->agency_id !== null;
    }

    public function getTotalLiveHoursAttribute(): float
    {
        return round(($this->total_live_seconds + $this->total_party_seconds) / 3600, 2);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeAgencyHosts($query)
    {
        return $query->where('host_type', 'agency')->whereNotNull('agency_id');
    }

    public function scopeIndependentHosts($query)
    {
        return $query->where('host_type', 'independent')->whereNull('agency_id');
    }
}
