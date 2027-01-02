<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PromotionalCallSetting extends Model
{
    protected $table = 'promotional_call_settings';

    protected $fillable = [
        'free_trial_enabled',
        'host_calling_enabled',
        'random_calling_enabled',
        'direct_calling_enabled',
        'auto_matching_enabled',
        'host_snapshot_enabled',
        'snapshot_retention_days',
        'default_trial_duration',
        'daily_free_call_limit',
        'repeat_call_cooldown_minutes',
        'per_minute_coin_rate',
        'billing_interval_seconds',
        'minimum_wallet_balance',
        'host_commission_percent',
        'platform_commission_percent',
        'recharge_continuation_enabled',
        'recharge_popup_enabled',
        'recharge_grace_period_seconds',
        'rtc_media_policy_on_popup',
        'call_end_on_x',
        'carousel_enabled',
        'carousel_auto_slide',
        'carousel_slide_duration_ms',
        'carousel_animation_type',
        'carousel_max_hosts',
        'auto_followup_chat_enabled',
        'followup_message_template',
    ];

    protected $casts = [
        'free_trial_enabled' => 'boolean',
        'host_calling_enabled' => 'boolean',
        'random_calling_enabled' => 'boolean',
        'direct_calling_enabled' => 'boolean',
        'auto_matching_enabled' => 'boolean',
        'host_snapshot_enabled' => 'boolean',
        'snapshot_retention_days' => 'integer',
        'default_trial_duration' => 'integer',
        'daily_free_call_limit' => 'integer',
        'repeat_call_cooldown_minutes' => 'integer',
        'per_minute_coin_rate' => 'integer',
        'billing_interval_seconds' => 'integer',
        'minimum_wallet_balance' => 'integer',
        'host_commission_percent' => 'integer',
        'platform_commission_percent' => 'integer',
        'recharge_continuation_enabled' => 'boolean',
        'recharge_popup_enabled' => 'boolean',
        'recharge_grace_period_seconds' => 'integer',
        'call_end_on_x' => 'boolean',
        'carousel_enabled' => 'boolean',
        'carousel_auto_slide' => 'boolean',
        'carousel_slide_duration_ms' => 'integer',
        'carousel_max_hosts' => 'integer',
        'auto_followup_chat_enabled' => 'boolean',
    ];

    public static function current(): self
    {
        return static::firstOrCreate([], [
            'free_trial_enabled' => true,
            'host_calling_enabled' => true,
            'random_calling_enabled' => true,
            'direct_calling_enabled' => true,
            'host_snapshot_enabled' => true,
            'default_trial_duration' => 10,
            'daily_free_call_limit' => 5,
            'repeat_call_cooldown_minutes' => 15,
            'per_minute_coin_rate' => 100,
            'billing_interval_seconds' => 60,
            'minimum_wallet_balance' => 100,
            'host_commission_percent' => 60,
            'platform_commission_percent' => 40,
            'recharge_continuation_enabled' => true,
            'auto_followup_chat_enabled' => true,
            'followup_message_template' => 'Hey! Thanks for connecting with me on video call. Message me anytime or call back whenever you are ready!',
        ]);
    }
}
