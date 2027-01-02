<?php

namespace App\Http\Controllers\Api;

use App\Events\SmartCallRealtimeEvent;
use App\Http\Controllers\Controller;
use App\Models\CallSession;
use App\Models\HostCallSnapshot;
use App\Models\PromotionalCallSetting;
use App\Models\User;
use App\Services\PromotionalCall\CallingEngineService;
use App\Services\PromotionalCall\HostCarouselService;
use App\Services\PromotionalCall\PromotionalEngineService;
use App\Services\PromotionalCall\SnapshotEngineService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SmartHostCallApiController extends Controller
{
    public function __construct(
        private readonly PromotionalEngineService $promotionalEngine,
        private readonly CallingEngineService $callingEngine,
        private readonly SnapshotEngineService $snapshotEngine,
        private readonly HostCarouselService $carouselService
    ) {}

    /**
     * POST /api/smart-calls/presence
     * Registers User/Host in the Available Pool & updates online status.
     */
    public function updatePresence(Request $request): JsonResponse
    {
        $user = $request->user();
        $isOnline = $request->boolean('is_online', true);
        $availability = (string) $request->input('availability', $isOnline ? 'available' : 'offline');

        $state = $this->callingEngine->updatePresence($user, $isOnline, $availability);

        return response()->json([
            'success' => true,
            'data' => $state,
        ]);
    }

    /**
     * GET /api/smart-calls/available-users
     * Host discovers online, available, non-busy users (including zero-balance users!).
     */
    public function availableUsers(Request $request): JsonResponse
    {
        $host = $request->user();
        $limit = min(50, max(1, (int) $request->input('limit', 30)));
        $users = $this->callingEngine->getAvailableUsersForHost($host, $limit);

        return response()->json([
            'success' => true,
            'count' => $users->count(),
            'data' => $users->values(),
        ]);
    }

    /**
     * POST /api/smart-calls/host/direct-call
     * Host initiates a direct video/audio call to a specific available User.
     */
    public function initiateDirectCall(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'target_user_id' => 'required|integer|exists:users,id',
            'call_type' => 'nullable|in:video,audio',
        ]);

        $res = $this->callingEngine->initiateHostDirectCall(
            $request->user(),
            (int) $validated['target_user_id'],
            (string) ($validated['call_type'] ?? 'video')
        );

        return response()->json($res, $res['code'] ?? 200);
    }

    /**
     * POST /api/smart-calls/host/random-call
     * Host requests a random call — Laravel automatically selects an eligible User from Available Pool.
     */
    public function initiateRandomCall(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'call_type' => 'nullable|in:video,audio',
        ]);

        $res = $this->callingEngine->initiateHostRandomCall(
            $request->user(),
            (string) ($validated['call_type'] ?? 'video')
        );

        return response()->json($res, $res['code'] ?? 200);
    }

    /**
     * POST /api/smart-calls/{callSession}/accept
     * User accepts incoming promotional/paid call -> starts server-assigned Free Trial countdown.
     */
    public function acceptCall(Request $request, CallSession $callSession): JsonResponse
    {
        $res = $this->callingEngine->acceptCall($callSession, $request->user());
        return response()->json($res, $res['code'] ?? 200);
    }

    /**
     * POST /api/smart-calls/{callSession}/billing-tick
     * Server-controlled idempotent billing tick (0 deduction during free trial; paid billing after).
     */
    public function billingTick(Request $request, CallSession $callSession): JsonResponse
    {
        $validated = $request->validate([
            'elapsed_seconds' => 'required|integer|min:0',
            'idempotency_key' => 'required|string|max:80',
        ]);

        $res = $this->callingEngine->processBillingTick(
            $callSession,
            (int) $validated['elapsed_seconds'],
            (string) $validated['idempotency_key']
        );

        return response()->json($res, $res['code'] ?? 200);
    }

    /**
     * POST /api/smart-calls/{callSession}/end
     * Ends/rejects/cancels call, records immutable promotional cost, and triggers automatic post-call Chat message.
     */
    public function endCall(Request $request, CallSession $callSession): JsonResponse
    {
        $validated = $request->validate([
            'end_reason' => 'nullable|string|max:64',
            'duration_seconds' => 'nullable|integer|min:0',
        ]);

        $res = $this->callingEngine->endCall(
            $callSession,
            $request->user(),
            (string) ($validated['end_reason'] ?? 'ended'),
            isset($validated['duration_seconds']) ? (int) $validated['duration_seconds'] : null
        );

        return response()->json($res, $res['code'] ?? 200);
    }

    /**
     * GET /api/smart-calls/host/snapshot-config
     * Returns Host's current snapshot configuration & consent status.
     */
    public function getSnapshotConfig(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->snapshotEngine->getHostSnapshotConfig($request->user()->id),
        ]);
    }

    /**
     * POST /api/smart-calls/host/snapshot-config
     * Host enables/disables transparent local camera snapshot sharing with explicit consent.
     */
    public function updateSnapshotConfig(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'enabled' => 'required|boolean',
            'consent_accepted' => 'required|boolean',
            'capture_mode' => 'nullable|in:manual,auto,event_based',
        ]);

        $setting = $this->snapshotEngine->updateHostConsentAndToggle(
            $request->user()->id,
            (bool) $validated['enabled'],
            (bool) $validated['consent_accepted'],
            $validated['capture_mode'] ?? null
        );

        return response()->json([
            'success' => true,
            'data' => $setting,
        ]);
    }

    /**
     * POST /api/smart-calls/{callSession}/host-snapshot
     * Uploads a compressed frame from the Host's OWN local camera feed ONLY -> creates Chat Image Message.
     */
    public function uploadHostSnapshot(Request $request, CallSession $callSession): JsonResponse
    {
        $validated = $request->validate([
            'image' => 'required|image|mimes:jpg,jpeg,png,webp|max:4096',
            'source_feed' => 'required|string|in:host_local_camera',
        ]);

        $res = $this->snapshotEngine->processHostSnapshot(
            $request->user(),
            $callSession,
            $request->file('image'),
            (string) $validated['source_feed']
        );

        return response()->json($res, $res['code'] ?? 200);
    }

    /**
     * GET /api/smart-calls/history
     * Returns user's/host's smart call history with trial & paid breakdown.
     */
    public function history(Request $request): JsonResponse
    {
        $uid = $request->user()->id;
        $sessions = CallSession::with(['caller:id,name,avatar', 'receiver:id,name,avatar'])
            ->where(function ($q) use ($uid) {
                $q->where('caller_id', $uid)->orWhere('receiver_id', $uid);
            })
            ->orderByDesc('id')
            ->limit(40)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $sessions,
        ]);
    }

    /**
     * GET /api/smart-calls/policy
     * Returns live Admin-configured promotional calling, recharge popup & carousel settings.
     */
    public function policy(Request $request): JsonResponse
    {
        $settings = PromotionalCallSetting::current();
        $hostConfig = $this->snapshotEngine->getHostSnapshotConfig($request->user()->id);

        return response()->json([
            'success' => true,
            'data' => [
                'free_trial_enabled' => $settings->free_trial_enabled,
                'auto_matching_enabled' => $settings->auto_matching_enabled,
                'per_minute_coin_rate' => $settings->per_minute_coin_rate,
                'billing_interval_seconds' => $settings->billing_interval_seconds,
                'minimum_wallet_balance' => $settings->minimum_wallet_balance,
                'recharge_continuation_enabled' => $settings->recharge_continuation_enabled,
                'recharge_popup_enabled' => $settings->recharge_popup_enabled,
                'recharge_grace_period_seconds' => $settings->recharge_grace_period_seconds,
                'rtc_media_policy_on_popup' => $settings->rtc_media_policy_on_popup,
                'call_end_on_x' => $settings->call_end_on_x,
                'carousel_enabled' => $settings->carousel_enabled,
                'carousel_auto_slide' => $settings->carousel_auto_slide,
                'carousel_slide_duration_ms' => $settings->carousel_slide_duration_ms,
                'carousel_animation_type' => $settings->carousel_animation_type,
                'auto_followup_chat_enabled' => $settings->auto_followup_chat_enabled,
                'host_config' => $hostConfig,
            ],
        ]);
    }

    /**
     * GET /api/hosts/carousel
     * Dynamic Background Host Promotional Carousel (strictly separate from active Call Host).
     */
    public function hostCarousel(Request $request): JsonResponse
    {
        $campaignId = $request->filled('campaign_id') ? (int) $request->input('campaign_id') : null;
        $excludeHostId = $request->filled('exclude_host_id') ? (int) $request->input('exclude_host_id') : null;

        return response()->json([
            'success' => true,
            'data' => $this->carouselService->getCarouselPayload($campaignId, $excludeHostId),
        ]);
    }

    /**
     * GET /api/smart-calls/{callSession}/status
     * Live call session status & remaining trial/paid state.
     */
    public function callStatus(Request $request, CallSession $callSession): JsonResponse
    {
        $uid = (int) $request->user()->id;
        if ($uid !== (int) $callSession->caller_id && $uid !== (int) $callSession->receiver_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $elapsed = $callSession->answered_at ? (int) now()->diffInSeconds($callSession->answered_at) : 0;
        $trialDuration = (int) ($callSession->trial_duration ?: $callSession->free_duration_seconds);
        $trialRemaining = $callSession->is_promotional ? max(0, $trialDuration - $elapsed) : 0;

        return response()->json([
            'success' => true,
            'data' => [
                'call_id' => $callSession->id,
                'call_uuid' => $callSession->call_uuid,
                'status' => $callSession->status,
                'is_active' => in_array($callSession->status, ['ringing', 'connected'], true),
                'is_promotional' => (bool) $callSession->is_promotional,
                'trial_duration' => $trialDuration,
                'trial_remaining_seconds' => $trialRemaining,
                'elapsed_seconds' => $elapsed,
                'rate_per_minute' => (int) $callSession->rate_per_minute,
                'coins_deducted' => (int) $callSession->coins_deducted,
                'user_coins' => (int) ($request->user()->coins ?? 0),
            ],
        ]);
    }

    /**
     * GET /api/smart-calls/{callSession}/trial
     * Authoritative server-assigned trial duration & campaign details.
     */
    public function callTrial(Request $request, CallSession $callSession): JsonResponse
    {
        $trialDuration = (int) ($callSession->trial_duration ?: $callSession->free_duration_seconds);
        return response()->json([
            'success' => true,
            'data' => [
                'call_id' => $callSession->id,
                'campaign_id' => $callSession->campaign_id,
                'is_free_trial' => (bool) $callSession->is_free_trial,
                'is_promotional' => (bool) $callSession->is_promotional,
                'trial_duration' => $trialDuration,
                'rate_per_minute' => (int) $callSession->rate_per_minute,
            ],
        ]);
    }

    /**
     * POST /api/smart-calls/{callSession}/continue
     * Continues an ALREADY ACTIVE call into Paid Mode after verified Recharge.
     * Never creates a new chargeable call if the original session has ended!
     */
    public function continueCall(Request $request, CallSession $callSession): JsonResponse
    {
        $user = $request->user();
        $uid = (int) $user->id;
        if ($uid !== (int) $callSession->caller_id && $uid !== (int) $callSession->receiver_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        if ($callSession->status !== 'connected') {
            return response()->json([
                'success' => false,
                'call_ended' => true,
                'message' => 'The original call session has already ended.',
            ], 409);
        }

        $settings = PromotionalCallSetting::current();
        if (!$settings->recharge_continuation_enabled) {
            return response()->json([
                'success' => false,
                'message' => 'Call continuation after recharge is disabled by Admin.',
            ], 403);
        }

        $freshUser = User::find($uid);
        $rate = max(1, (int) ($callSession->rate_per_minute ?: $settings->per_minute_coin_rate));
        $currentCoins = (int) ($freshUser?->coins ?? 0);

        if ($currentCoins < $rate) {
            return response()->json([
                'success' => false,
                'insufficient_balance' => true,
                'current_coins' => $currentCoins,
                'required_coins' => $rate,
                'message' => 'Insufficient balance. Please complete recharge to continue.',
            ], 402);
        }

        broadcast(new SmartCallRealtimeEvent('CallContinuationRequested', [
            'call_session_id' => $callSession->id,
            'call_uuid' => $callSession->call_uuid,
            'user_id' => $uid,
            'current_coins' => $currentCoins,
        ], ["user.{$callSession->caller_id}", "user.{$callSession->receiver_id}"]));

        broadcast(new SmartCallRealtimeEvent('PaidCallStarted', [
            'call_session_id' => $callSession->id,
            'call_uuid' => $callSession->call_uuid,
            'rate_per_minute' => $rate,
            'remaining_coins' => $currentCoins,
        ], ["user.{$callSession->caller_id}", "user.{$callSession->receiver_id}"]));

        return response()->json([
            'success' => true,
            'message' => 'Call resumed in Paid Mode.',
            'data' => [
                'call_id' => $callSession->id,
                'status' => 'connected',
                'phase' => 'paid',
                'current_coins' => $currentCoins,
                'rate_per_minute' => $rate,
            ],
        ]);
    }

    /**
     * POST /api/smart-calls/auto-match
     * Automatic Host-User matching (only when Admin enabled auto_matching_enabled).
     */
    public function autoMatch(Request $request): JsonResponse
    {
        $settings = PromotionalCallSetting::current();
        if (!$settings->auto_matching_enabled) {
            return response()->json([
                'success' => false,
                'message' => 'Automatic Host-User matching is disabled by Admin.',
            ], 403);
        }

        $res = $this->callingEngine->initiateHostRandomCall(
            $request->user(),
            (string) $request->input('call_type', 'video')
        );

        return response()->json($res, $res['code'] ?? 200);
    }
}
