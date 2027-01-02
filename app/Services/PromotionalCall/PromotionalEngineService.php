<?php

namespace App\Services\PromotionalCall;

use App\Events\SmartCallRealtimeEvent;
use App\Models\CallSession;
use App\Models\HostSnapshotSetting;
use App\Models\PromotionalCallCampaign;
use App\Models\PromotionalCallCost;
use App\Models\PromotionalCallSetting;
use App\Models\PromotionalCallUsage;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * MODULE 1: Promotional Engine
 * Determines who gets how many free trial seconds, how many free calls,
 * evaluates Admin-controlled campaigns, and records immutable promotional costs.
 * Works completely independently of User Wallet Balance (zero-balance users eligible).
 */
class PromotionalEngineService
{
    /**
     * Evaluate promotional free trial eligibility for (User, Host) WITHOUT checking user coin balance.
     *
     * @return array{eligible: bool, campaign: ?PromotionalCallCampaign, trial_duration: int, reason: string}
     */
    public function evaluateEligibility(User $user, User $host): array
    {
        $settings = PromotionalCallSetting::current();
        if (!$settings->free_trial_enabled) {
            return [
                'eligible' => false,
                'campaign' => null,
                'trial_duration' => 0,
                'reason' => 'Platform free trial system is currently disabled by Admin.',
            ];
        }

        // Check per-host promotional eligibility
        $hostConfig = HostSnapshotSetting::forHost($host->id);
        if (!$hostConfig->promotional_eligible) {
            return [
                'eligible' => false,
                'campaign' => null,
                'trial_duration' => 0,
                'reason' => 'Host is not enabled for promotional calls.',
            ];
        }

        // Global daily free call cap per user
        $todayUserTrials = PromotionalCallUsage::where('user_id', $user->id)
            ->whereDate('usage_date', today())
            ->whereIn('status', ['assigned', 'started', 'completed'])
            ->count();

        if ($settings->daily_free_call_limit > 0 && $todayUserTrials >= $settings->daily_free_call_limit) {
            return [
                'eligible' => false,
                'campaign' => null,
                'trial_duration' => 0,
                'reason' => 'User has reached the daily free trial call limit.',
            ];
        }

        $isNewUser = $this->isNewUser($user);
        $userCoins = (int) ($user->coins ?? 0);

        $campaigns = PromotionalCallCampaign::active()->get();

        foreach ($campaigns as $campaign) {
            if (!$this->matchesCampaignEligibility($campaign, $user, $host, $isNewUser, $userCoins)) {
                continue;
            }

            if (!$this->withinCampaignLimits($campaign, $user)) {
                continue;
            }

            $duration = $this->selectTrialDuration($campaign, $settings);
            if ($duration <= 0) {
                continue;
            }

            return [
                'eligible' => true,
                'campaign' => $campaign,
                'trial_duration' => $duration,
                'reason' => 'Promotional campaign matched: ' . $campaign->name,
            ];
        }

        return [
            'eligible' => false,
            'campaign' => null,
            'trial_duration' => 0,
            'reason' => 'No active promotional campaign matched.',
        ];
    }

    /**
     * Reserve a promotional trial usage record for a newly created CallSession.
     */
    public function assignTrialToCall(CallSession $session, PromotionalCallCampaign $campaign, User $user, User $host, int $duration): PromotionalCallUsage
    {
        $usage = PromotionalCallUsage::firstOrCreate(
            ['call_session_id' => $session->id],
            [
                'campaign_id' => $campaign->id,
                'user_id' => $user->id,
                'host_id' => $host->id,
                'trial_duration' => $duration,
                'usage_date' => today(),
                'status' => 'assigned',
            ]
        );

        broadcast(new SmartCallRealtimeEvent('FreeTrialAssigned', [
            'call_session_id' => $session->id,
            'call_uuid' => $session->call_uuid,
            'campaign_id' => $campaign->id,
            'campaign_name' => $campaign->name,
            'user_id' => $user->id,
            'host_id' => $host->id,
            'trial_duration' => $duration,
        ], ["user.{$user->id}", "user.{$host->id}"]));

        return $usage;
    }

    /**
     * Mark trial started when the User accepts the call.
     */
    public function markTrialStarted(CallSession $session): void
    {
        PromotionalCallUsage::where('call_session_id', $session->id)
            ->update(['status' => 'started']);

        broadcast(new SmartCallRealtimeEvent('FreeTrialStarted', [
            'call_session_id' => $session->id,
            'call_uuid' => $session->call_uuid,
            'trial_duration' => (int) ($session->trial_duration ?: $session->free_duration_seconds),
        ], ["user.{$session->caller_id}", "user.{$session->receiver_id}"]));
    }

    /**
     * Finalize promotional usage and create the immutable PromotionalCallCost audit record.
     * Deducts 0 coins from User and 0 coins from Host.
     * Compensates Host ONLY if Admin explicitly enabled host_compensation_enabled on the campaign AND host is eligible.
     */
    public function finalizePromotionalCall(CallSession $session, int $actualSeconds, bool $wasAnswered): ?PromotionalCallCost
    {
        if (!$session->is_promotional || !$session->campaign_id) {
            return null;
        }

        $usage = PromotionalCallUsage::where('call_session_id', $session->id)->first();
        if (!$wasAnswered) {
            if ($usage) {
                $usage->update(['status' => 'cancelled']);
            }
            return null;
        }

        if ($usage && $usage->status !== 'completed') {
            $usage->update(['status' => 'completed']);
        }

        // Idempotent: never create duplicate immutable cost records for the same call session
        $existingCost = PromotionalCallCost::where('call_session_id', $session->id)->first();
        if ($existingCost) {
            return $existingCost;
        }

        $campaign = PromotionalCallCampaign::find($session->campaign_id);
        if (!$campaign) {
            return null;
        }

        $trialLimit = (int) ($session->trial_duration ?: $session->free_duration_seconds);
        $promoDuration = min($actualSeconds, $trialLimit);

        $hostId = $session->is_host_initiated ? $session->caller_id : $session->receiver_id;
        $userId = $session->is_host_initiated ? $session->receiver_id : $session->caller_id;

        $hostConfig = HostSnapshotSetting::forHost($hostId);
        $hostCompensation = 0;

        if ($campaign->host_compensation_enabled && $hostConfig->promotional_compensation_eligible && $promoDuration > 0) {
            if ($campaign->host_compensation_policy === 'fixed_per_call') {
                $hostCompensation = (int) $campaign->host_compensation_coins;
            } elseif ($campaign->host_compensation_policy === 'per_second') {
                $hostCompensation = (int) ($campaign->host_compensation_coins * $promoDuration);
            }
        }

        $platformCost = (float) $campaign->platform_cost_per_call;

        return DB::transaction(function () use ($campaign, $session, $userId, $hostId, $promoDuration, $hostCompensation, $platformCost) {
            if ($hostCompensation > 0) {
                $host = User::where('id', $hostId)->lockForUpdate()->first();
                if ($host) {
                    $host->beans = (int) ($host->beans ?? 0) + $hostCompensation;
                    $host->save();
                }
            }

            return PromotionalCallCost::create([
                'campaign_id' => $campaign->id,
                'call_session_id' => $session->id,
                'user_id' => $userId,
                'host_id' => $hostId,
                'promotional_duration' => $promoDuration,
                'host_compensation' => $hostCompensation,
                'platform_cost' => $platformCost,
                'billing_notes' => 'Platform-sponsored free trial (' . $campaign->name . ')',
                'created_at' => now(),
            ]);
        });
    }

    /**
     * Select trial duration strictly on the server from Admin-configured campaign options.
     */
    public function selectTrialDuration(PromotionalCallCampaign $campaign, PromotionalCallSetting $settings): int
    {
        $options = collect($campaign->trial_duration_options ?? [])
            ->map(fn ($v) => (int) $v)
            ->filter(fn ($v) => $v > 0)
            ->values()
            ->all();

        if ($campaign->duration_mode === 'random' && !empty($options)) {
            return $options[array_rand($options)];
        }

        if ($campaign->default_trial_duration > 0) {
            return (int) $campaign->default_trial_duration;
        }

        if (!empty($options)) {
            return $options[0];
        }

        return max(1, (int) $settings->default_trial_duration);
    }

    private function isNewUser(User $user): bool
    {
        $completedPaidCalls = CallSession::where(function ($q) use ($user) {
            $q->where('caller_id', $user->id)->orWhere('receiver_id', $user->id);
        })->where('coins_deducted', '>', 0)->exists();

        if ($completedPaidCalls) {
            return false;
        }

        return $user->created_at ? $user->created_at->greaterThanOrEqualTo(now()->subDays(7)) : true;
    }

    private function matchesCampaignEligibility(
        PromotionalCallCampaign $campaign,
        User $user,
        User $host,
        bool $isNewUser,
        int $userCoins
    ): bool {
        // 1. Campaign type / User eligibility
        if ($campaign->campaign_type === 'new_user' && !$isNewUser) {
            return false;
        }
        if ($campaign->campaign_type === 'returning_user' && $isNewUser) {
            return false;
        }

        switch ($campaign->user_eligibility) {
            case 'new_user':
                if (!$isNewUser) return false;
                break;
            case 'existing_user':
                if ($isNewUser) return false;
                break;
            case 'zero_balance_only':
                if ($userCoins > 0) return false;
                break;
            case 'specific_users':
                $ids = array_map('intval', $campaign->eligible_user_ids ?? []);
                if (!in_array((int) $user->id, $ids, true)) return false;
                break;
        }

        if ($campaign->campaign_type === 'user_specific') {
            $ids = array_map('intval', $campaign->eligible_user_ids ?? []);
            if (!empty($ids) && !in_array((int) $user->id, $ids, true)) return false;
        }

        // 2. Host eligibility
        switch ($campaign->host_eligibility) {
            case 'verified_hosts':
                if (!($host->is_verified ?? false) && ($host->kyc_status ?? '') !== 'approved') return false;
                break;
            case 'specific_hosts':
                $hostIds = array_map('intval', $campaign->eligible_host_ids ?? []);
                if (!in_array((int) $host->id, $hostIds, true)) return false;
                break;
        }

        if ($campaign->campaign_type === 'host_specific') {
            $hostIds = array_map('intval', $campaign->eligible_host_ids ?? []);
            if (!empty($hostIds) && !in_array((int) $host->id, $hostIds, true)) return false;
        }

        return true;
    }

    private function withinCampaignLimits(PromotionalCallCampaign $campaign, User $user): bool
    {
        // Daily limit per user for this campaign
        if ($campaign->daily_limit > 0) {
            $todayCount = PromotionalCallUsage::where('campaign_id', $campaign->id)
                ->where('user_id', $user->id)
                ->whereDate('usage_date', today())
                ->whereIn('status', ['assigned', 'started', 'completed'])
                ->count();
            if ($todayCount >= $campaign->daily_limit) {
                return false;
            }
        }

        // Max total trials per user based on reset_policy
        if ($campaign->max_total_trials > 0) {
            $q = PromotionalCallUsage::where('campaign_id', $campaign->id)
                ->where('user_id', $user->id)
                ->whereIn('status', ['assigned', 'started', 'completed']);

            if ($campaign->reset_policy === 'daily') {
                $q->whereDate('usage_date', today());
            } elseif ($campaign->reset_policy === 'weekly') {
                $q->where('usage_date', '>=', now()->startOfWeek()->toDateString());
            }

            if ($q->count() >= $campaign->max_total_trials) {
                return false;
            }
        }

        return true;
    }
}
