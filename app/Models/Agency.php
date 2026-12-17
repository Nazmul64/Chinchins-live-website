<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Agency extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'agencies';

    protected $fillable = [
        'agency_code',
        'invite_code',
        'name',
        'logo',
        'owner_user_id',
        'email',
        'phone',
        'country',
        'address',
        'description',
        'status',
        'commission_config_id',
        'custom_agency_percentage',
        'min_host_requirement',
        'monthly_target_coins',
        'tier_level',
        'payment_details',
        'can_act_as_reseller',
        'approved_by',
        'approved_at',
        'suspension_reason',
    ];

    protected $casts = [
        'custom_agency_percentage' => 'decimal:2',
        'min_host_requirement'     => 'integer',
        'monthly_target_coins'     => 'integer',
        'payment_details'          => 'array',
        'can_act_as_reseller'      => 'boolean',
        'approved_at'              => 'datetime',
    ];

    protected $appends = ['logo_url'];

    public static function generateUniqueCode(string $countryCode = 'BD'): string
    {
        $prefix = 'CHIN-' . strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $countryCode) ?: 'GL', 0, 2));
        do {
            $num = str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
            $code = $prefix . $num;
        } while (static::withTrashed()->where('agency_code', $code)->exists());

        return $code;
    }

    public static function generateInviteCode(): string
    {
        do {
            $code = 'AG-' . strtoupper(Str::random(6));
        } while (static::withTrashed()->where('invite_code', $code)->exists());

        return $code;
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function commissionConfig(): BelongsTo
    {
        return $this->belongsTo(CommissionConfig::class, 'commission_config_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function hosts(): HasMany
    {
        return $this->hasMany(Host::class, 'agency_id');
    }

    public function activeHosts(): HasMany
    {
        return $this->hasMany(Host::class, 'agency_id')->where('status', 'active');
    }

    public function staff(): HasMany
    {
        return $this->hasMany(AgencyStaff::class, 'agency_id');
    }

    public function hostApplications(): HasMany
    {
        return $this->hasMany(HostApplication::class, 'agency_id');
    }

    public function earnings(): HasMany
    {
        return $this->hasMany(AgencyEarning::class, 'agency_id');
    }

    public function wallet(): ?HostAgencyWallet
    {
        return HostAgencyWallet::firstOrCreate(
            ['owner_type' => 'agency', 'owner_id' => $this->id, 'currency' => 'BDT'],
            ['available_balance' => 0, 'pending_balance' => 0, 'locked_balance' => 0]
        );
    }

    public function withdrawals(): HasMany
    {
        return $this->hasMany(HostAgencyWithdrawal::class, 'owner_id')->where('owner_type', 'agency');
    }

    public function getLogoUrlAttribute(): string
    {
        if (!empty($this->logo)) {
            if (str_starts_with($this->logo, 'http://') || str_starts_with($this->logo, 'https://')) {
                return $this->logo;
            }
            return asset(ltrim($this->logo, '/'));
        }
        return 'https://ui-avatars.com/api/?name=' . urlencode($this->name) . '&background=6366f1&color=fff&size=200&bold=true';
    }
}
