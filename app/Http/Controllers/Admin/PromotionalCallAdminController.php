<?php

namespace App\Http\Controllers\Admin;

use App\Events\SmartCallRealtimeEvent;
use App\Http\Controllers\Controller;
use App\Models\CallSession;
use App\Models\HostCallSnapshot;
use App\Models\HostCarouselItem;
use App\Models\HostSnapshotSetting;
use App\Models\PromotionalCallCampaign;
use App\Models\PromotionalCallCost;
use App\Models\PromotionalCallSetting;
use App\Models\PromotionalCallUsage;
use App\Models\User;
use App\Services\PromotionalCall\HostCarouselService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class PromotionalCallAdminController extends Controller
{
    public function index(): View
    {
        $settings = PromotionalCallSetting::current();
        $today = today();

        // Dashboard real-time metrics
        $totalOnlineUsers = Schema::hasTable('user_availabilities')
            ? DB::table('user_availabilities')->where('is_online', true)->where('last_seen', '>=', now()->subMinutes(10))->count()
            : (Schema::hasColumn('users', 'is_online') ? User::where('is_online', true)->count() : 0);

        $totalAvailableUsers = Schema::hasTable('user_availabilities')
            ? DB::table('user_availabilities')->where('is_online', true)->where('availability', 'available')->where('last_seen', '>=', now()->subMinutes(10))->count()
            : $totalOnlineUsers;

        $onlineHosts = User::where(function ($q) {
            if (Schema::hasColumn('users', 'role')) {
                $q->where('role', 'host');
            }
            if (Schema::hasColumn('users', 'is_host')) {
                $q->orWhere('is_host', true);
            }
        })->when(Schema::hasColumn('users', 'is_online'), fn ($q) => $q->where('is_online', true))->count();

        $activeVideoCalls = CallSession::whereIn('status', ['ringing', 'connected'])
            ->where('created_at', '>=', now()->subHours(2))
            ->count();

        $freeCallsToday = CallSession::where('is_promotional', true)->whereDate('created_at', $today)->count();
        $paidCallsToday = CallSession::where('coins_deducted', '>', 0)->whereDate('created_at', $today)->count();
        $newUserFreeCalls = PromotionalCallUsage::whereHas('campaign', fn ($q) => $q->where('campaign_type', 'new_user'))->count();
        $totalPromotionalCalls = PromotionalCallUsage::count();
        $totalPaidCoins = (int) CallSession::sum('coins_deducted');
        $totalHostEarnings = (int) CallSession::sum('host_earned_coins') + (int) PromotionalCallCost::sum('host_compensation');
        $totalPlatformPromoCost = (float) PromotionalCallCost::sum('platform_cost');

        $campaigns = PromotionalCallCampaign::withCount('usages')
            ->orderByDesc('priority')
            ->orderByDesc('id')
            ->get();

        $hosts = User::where(function ($q) {
            if (Schema::hasColumn('users', 'role')) {
                $q->where('role', 'host');
            }
            if (Schema::hasColumn('users', 'is_host')) {
                $q->orWhere('is_host', true);
            }
        })->orderByDesc('id')->limit(60)->get();

        $hostSettings = HostSnapshotSetting::whereIn('host_id', $hosts->pluck('id'))
            ->get()
            ->keyBy('host_id');

        $recentCosts = PromotionalCallCost::with(['campaign:id,name', 'user:id,name', 'host:id,name'])
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $recentSnapshots = HostCallSnapshot::with(['host:id,name', 'user:id,name'])
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        $carouselItems = HostCarouselItem::with(['host:id,name,avatar', 'campaign:id,name'])
            ->orderByDesc('display_priority')
            ->orderByDesc('id')
            ->get();

        return view('admin.promotional_calls.index', compact(
            'settings',
            'totalOnlineUsers',
            'totalAvailableUsers',
            'onlineHosts',
            'activeVideoCalls',
            'freeCallsToday',
            'paidCallsToday',
            'newUserFreeCalls',
            'totalPromotionalCalls',
            'totalPaidCoins',
            'totalHostEarnings',
            'totalPlatformPromoCost',
            'campaigns',
            'hosts',
            'hostSettings',
            'recentCosts',
            'recentSnapshots',
            'carouselItems'
        ));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $settings = PromotionalCallSetting::current();
        $settings->update([
            'free_trial_enabled' => $request->boolean('free_trial_enabled'),
            'host_calling_enabled' => $request->boolean('host_calling_enabled'),
            'random_calling_enabled' => $request->boolean('random_calling_enabled'),
            'direct_calling_enabled' => $request->boolean('direct_calling_enabled'),
            'auto_matching_enabled' => $request->boolean('auto_matching_enabled'),
            'host_snapshot_enabled' => $request->boolean('host_snapshot_enabled'),
            'snapshot_retention_days' => max(1, (int) $request->input('snapshot_retention_days', 30)),
            'default_trial_duration' => max(1, (int) $request->input('default_trial_duration', 10)),
            'daily_free_call_limit' => max(0, (int) $request->input('daily_free_call_limit', 5)),
            'repeat_call_cooldown_minutes' => max(1, (int) $request->input('repeat_call_cooldown_minutes', 15)),
            'per_minute_coin_rate' => max(1, (int) $request->input('per_minute_coin_rate', 100)),
            'billing_interval_seconds' => max(10, (int) $request->input('billing_interval_seconds', 60)),
            'minimum_wallet_balance' => max(0, (int) $request->input('minimum_wallet_balance', 100)),
            'host_commission_percent' => min(100, max(0, (int) $request->input('host_commission_percent', 60))),
            'platform_commission_percent' => min(100, max(0, (int) $request->input('platform_commission_percent', 40))),
            'recharge_continuation_enabled' => $request->boolean('recharge_continuation_enabled'),
            'recharge_popup_enabled' => $request->boolean('recharge_popup_enabled'),
            'recharge_grace_period_seconds' => max(10, (int) $request->input('recharge_grace_period_seconds', 45)),
            'rtc_media_policy_on_popup' => in_array($request->input('rtc_media_policy_on_popup'), ['keep_alive', 'pause_media', 'disconnect'], true)
                ? $request->input('rtc_media_policy_on_popup')
                : 'keep_alive',
            'call_end_on_x' => $request->boolean('call_end_on_x'),
            'carousel_enabled' => $request->boolean('carousel_enabled'),
            'carousel_auto_slide' => $request->boolean('carousel_auto_slide'),
            'carousel_slide_duration_ms' => max(1200, (int) $request->input('carousel_slide_duration_ms', 3500)),
            'carousel_animation_type' => in_array($request->input('carousel_animation_type'), ['fade', 'slide', 'scale'], true)
                ? $request->input('carousel_animation_type')
                : 'fade',
            'carousel_max_hosts' => max(1, min(30, (int) $request->input('carousel_max_hosts', 10))),
            'auto_followup_chat_enabled' => $request->boolean('auto_followup_chat_enabled'),
            'followup_message_template' => trim((string) $request->input('followup_message_template', '')),
        ]);

        broadcast(new SmartCallRealtimeEvent('PromotionalCampaignUpdated', [
            'action' => 'settings_updated',
            'free_trial_enabled' => $settings->free_trial_enabled,
        ], ['promotional.campaigns']));

        return back()->with('success', 'Promotional Video Calling settings saved & synced live.');
    }

    public function storeCampaign(Request $request): RedirectResponse
    {
        $data = $this->validateCampaign($request);
        $campaign = PromotionalCallCampaign::create($data);

        broadcast(new SmartCallRealtimeEvent('PromotionalCampaignUpdated', [
            'action' => 'created',
            'campaign_id' => $campaign->id,
            'name' => $campaign->name,
        ], ['promotional.campaigns']));

        return back()->with('success', "Campaign \"{$campaign->name}\" created successfully.");
    }

    public function updateCampaign(Request $request, PromotionalCallCampaign $campaign): RedirectResponse
    {
        $data = $this->validateCampaign($request);
        $campaign->update($data);

        broadcast(new SmartCallRealtimeEvent('PromotionalCampaignUpdated', [
            'action' => 'updated',
            'campaign_id' => $campaign->id,
            'name' => $campaign->name,
        ], ['promotional.campaigns']));

        return back()->with('success', "Campaign \"{$campaign->name}\" updated.");
    }

    public function toggleCampaign(PromotionalCallCampaign $campaign): RedirectResponse
    {
        $campaign->status = $campaign->status === 'active' ? 'paused' : 'active';
        $campaign->save();

        broadcast(new SmartCallRealtimeEvent('PromotionalCampaignUpdated', [
            'action' => 'toggled',
            'campaign_id' => $campaign->id,
            'status' => $campaign->status,
        ], ['promotional.campaigns']));

        return back()->with('success', "Campaign status changed to {$campaign->status}.");
    }

    public function deleteCampaign(PromotionalCallCampaign $campaign): RedirectResponse
    {
        $name = $campaign->name;
        $campaign->delete();

        broadcast(new SmartCallRealtimeEvent('PromotionalCampaignUpdated', [
            'action' => 'deleted',
            'name' => $name,
        ], ['promotional.campaigns']));

        return back()->with('success', "Campaign \"{$name}\" deleted.");
    }

    public function updateHostSetting(Request $request, int $hostId): RedirectResponse
    {
        $setting = HostSnapshotSetting::forHost($hostId);
        $setting->update([
            'host_calling_enabled' => $request->boolean('host_calling_enabled'),
            'random_calling_enabled' => $request->boolean('random_calling_enabled'),
            'direct_calling_enabled' => $request->boolean('direct_calling_enabled'),
            'promotional_eligible' => $request->boolean('promotional_eligible'),
            'promotional_compensation_eligible' => $request->boolean('promotional_compensation_eligible'),
            'enabled' => $request->boolean('enabled'),
            'capture_mode' => in_array($request->input('capture_mode'), ['manual', 'auto', 'event_based'], true)
                ? $request->input('capture_mode')
                : 'manual',
            'frequency_limit' => max(1, (int) $request->input('frequency_limit', 3)),
            'interval_seconds' => max(5, (int) $request->input('interval_seconds', 20)),
        ]);

        return back()->with('success', "Host #{$hostId} calling & snapshot settings updated.");
    }

    public function storeCarouselItem(Request $request, HostCarouselService $carouselService): RedirectResponse
    {
        $validated = $request->validate([
            'host_id' => 'required|integer|exists:users,id',
            'campaign_id' => 'nullable|integer|exists:promotional_call_campaigns,id',
            'profile_image' => 'nullable|string|max:512',
            'promotional_message' => 'nullable|string|max:255',
            'display_priority' => 'required|integer|min:0|max:1000',
            'start_at' => 'nullable|date',
            'end_at' => 'nullable|date',
            'status' => 'required|in:active,paused',
        ]);

        HostCarouselItem::create([
            'host_id' => (int) $validated['host_id'],
            'campaign_id' => $validated['campaign_id'] ?? null,
            'profile_image' => $validated['profile_image'] ?: null,
            'promotional_message' => $validated['promotional_message'] ?: 'Recharge & call me now!',
            'display_priority' => (int) $validated['display_priority'],
            'start_at' => $validated['start_at'] ?: null,
            'end_at' => $validated['end_at'] ?: null,
            'status' => $validated['status'],
        ]);

        $carouselService->broadcastUpdated('created');
        return back()->with('success', 'Host added to Background Promotional Carousel.');
    }

    public function deleteCarouselItem(HostCarouselItem $item, HostCarouselService $carouselService): RedirectResponse
    {
        $item->delete();
        $carouselService->broadcastUpdated('deleted');
        return back()->with('success', 'Host removed from Background Promotional Carousel.');
    }

    private function validateCampaign(Request $request): array
    {
        $validated = $request->validate([
            'name' => 'required|string|max:160',
            'campaign_type' => 'required|in:fixed,random,campaign,new_user,returning_user,host_specific,user_specific',
            'duration_mode' => 'required|in:fixed,random',
            'default_trial_duration' => 'required|integer|min:1|max:600',
            'trial_duration_options_csv' => 'nullable|string|max:200',
            'daily_limit' => 'required|integer|min:0|max:100',
            'max_total_trials' => 'required|integer|min:0|max:1000',
            'user_eligibility' => 'required|in:all,new_user,existing_user,zero_balance_only,specific_users',
            'host_eligibility' => 'required|in:all,verified_hosts,specific_hosts',
            'host_compensation_policy' => 'required|in:none,fixed_per_call,per_second',
            'host_compensation_coins' => 'nullable|integer|min:0',
            'platform_cost_per_call' => 'nullable|numeric|min:0',
            'priority' => 'required|integer|min:0|max:1000',
            'reset_policy' => 'required|in:daily,weekly,lifetime',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date',
            'status' => 'required|in:active,paused,ended',
        ]);

        $options = collect(explode(',', (string) ($validated['trial_duration_options_csv'] ?? '')))
            ->map(fn ($v) => (int) trim($v))
            ->filter(fn ($v) => $v > 0)
            ->unique()
            ->values()
            ->all();

        if (empty($options)) {
            $options = [(int) $validated['default_trial_duration']];
        }

        $eligibleUserIds = collect(explode(',', (string) $request->input('eligible_user_ids_csv', '')))
            ->map(fn ($v) => (int) trim($v))
            ->filter(fn ($v) => $v > 0)
            ->values()
            ->all();

        $eligibleHostIds = collect(explode(',', (string) $request->input('eligible_host_ids_csv', '')))
            ->map(fn ($v) => (int) trim($v))
            ->filter(fn ($v) => $v > 0)
            ->values()
            ->all();

        return [
            'name' => $validated['name'],
            'campaign_type' => $validated['campaign_type'],
            'duration_mode' => $validated['duration_mode'],
            'default_trial_duration' => (int) $validated['default_trial_duration'],
            'trial_duration_options' => $options,
            'daily_limit' => (int) $validated['daily_limit'],
            'max_total_trials' => (int) $validated['max_total_trials'],
            'user_eligibility' => $validated['user_eligibility'],
            'eligible_user_ids' => !empty($eligibleUserIds) ? $eligibleUserIds : null,
            'host_eligibility' => $validated['host_eligibility'],
            'eligible_host_ids' => !empty($eligibleHostIds) ? $eligibleHostIds : null,
            'host_compensation_enabled' => $request->boolean('host_compensation_enabled'),
            'host_compensation_policy' => $validated['host_compensation_policy'],
            'host_compensation_coins' => (int) ($validated['host_compensation_coins'] ?? 0),
            'platform_cost_per_call' => (float) ($validated['platform_cost_per_call'] ?? 0),
            'priority' => (int) $validated['priority'],
            'reset_policy' => $validated['reset_policy'],
            'starts_at' => $validated['starts_at'] ?: null,
            'ends_at' => $validated['ends_at'] ?: null,
            'status' => $validated['status'],
        ];
    }
}
