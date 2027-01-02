<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PromotionalCallCampaign extends Model
{
    use HasFactory;

    protected $table = 'promotional_call_campaigns';

    protected $fillable = [
        'name',
        'campaign_type',
        'duration_mode',
        'default_trial_duration',
        'trial_duration_options',
        'daily_limit',
        'max_total_trials',
        'user_eligibility',
        'eligible_user_ids',
        'host_eligibility',
        'eligible_host_ids',
        'host_compensation_enabled',
        'host_compensation_policy',
        'host_compensation_coins',
        'platform_cost_per_call',
        'priority',
        'reset_policy',
        'starts_at',
        'ends_at',
        'status',
    ];

    protected $casts = [
        'default_trial_duration' => 'integer',
        'trial_duration_options' => 'array',
        'daily_limit' => 'integer',
        'max_total_trials' => 'integer',
        'eligible_user_ids' => 'array',
        'eligible_host_ids' => 'array',
        'host_compensation_enabled' => 'boolean',
        'host_compensation_coins' => 'integer',
        'platform_cost_per_call' => 'decimal:2',
        'priority' => 'integer',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    public function usages()
    {
        return $this->hasMany(PromotionalCallUsage::class, 'campaign_id');
    }

    public function costs()
    {
        return $this->hasMany(PromotionalCallCost::class, 'campaign_id');
    }

    public function scopeActive($query)
    {
        $now = now();
        return $query->where('status', 'active')
            ->where(function ($q) use ($now) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            })
            ->orderByDesc('priority')
            ->orderBy('id');
    }
}
