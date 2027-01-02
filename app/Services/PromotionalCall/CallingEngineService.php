<?php

namespace App\Services\PromotionalCall;

use App\Events\SmartCallRealtimeEvent;
use App\Models\CallSession;
use App\Models\Conversation;
use App\Models\DirectMessage;
use App\Models\HostSnapshotSetting;
use App\Models\Message;
use App\Models\PromotionalCallSetting;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * MODULE 2: Calling Engine
 * Manages Available User Pool, Host Direct/Random Calling, Zero-Balance Promotional Calling,
 * Server-Controlled Paid Transition after Free Trial, and Idempotent Automatic Post-Call Chat.
 */
class CallingEngineService
{
    public function __construct(
        private readonly PromotionalEngineService $promotionalEngine
    ) {}

    /**
     * Update User/Host Online Presence & register in the Available Pool.
     */
    public function updatePresence(User $user, bool $isOnline, string $availability = 'available'): array
    {
        $validStates = ['available', 'busy', 'dnd', 'offline'];
        $state = $isOnline ? (in_array($availability, $validStates, true) ? $availability : 'available') : 'offline';

        if (Schema::hasTable('user_availabilities')) {
            DB::table('user_availabilities')->updateOrInsert(
                ['user_id' => $user->id],
                [
                    'is_online' => $isOnline,
                    'availability' => $state,
                    'last_seen' => now(),
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }

        if (Schema::hasColumn('users', 'is_online')) {
            $user->is_online = $isOnline;
        }
        if (Schema::hasColumn('users', 'last_seen_at')) {
            $user->last_seen_at = now();
        }
        $user->save();

        $eventName = !$isOnline
            ? 'UserOffline'
            : ($state === 'available'
                ? (($user->role === 'host' || ($user->is_host ?? false)) ? 'HostAvailable' : 'UserAvailable')
                : 'UserOnline');

        broadcast(new SmartCallRealtimeEvent($eventName, [
            'user_id' => $user->id,
            'name' => $user->name,
            'is_online' => $isOnline,
            'availability' => $state,
            'last_seen' => now()->toIso8601String(),
        ], ['presence.pool', "user.{$user->id}"]));

        return [
            'user_id' => $user->id,
            'is_online' => $isOnline,
            'availability' => $state,
            'last_seen' => now()->toIso8601String(),
        ];
    }

    /**
     * Discover available, non-busy, non-blocked users eligible for Host-Initiated Calling.
     * Note: Zero-balance users ARE INCLUDED!
     */
    public function getAvailableUsersForHost(User $host, int $limit = 30): Collection
    {
        $settings = PromotionalCallSetting::current();
        $cooldownCutoff = now()->subMinutes(max(1, (int) $settings->repeat_call_cooldown_minutes));

        // Users currently in an active/ringing call
        $busyUserIds = CallSession::whereIn('status', ['initiated', 'ringing', 'connected'])
            ->where('created_at', '>=', now()->subHours(2))
            ->get(['caller_id', 'receiver_id'])
            ->flatMap(fn ($s) => [$s->caller_id, $s->receiver_id])
            ->unique()
            ->all();

        // Users recently called by this host within cooldown window
        $recentlyCalledIds = CallSession::where('caller_id', $host->id)
            ->where('is_host_initiated', true)
            ->where('created_at', '>=', $cooldownCutoff)
            ->pluck('receiver_id')
            ->unique()
            ->all();

        // Blocked users (if table exists)
        $blockedIds = $this->getBlockedUserIds($host->id);

        $excludeIds = array_unique(array_merge([$host->id], $busyUserIds, $recentlyCalledIds, $blockedIds));

        $query = User::query()
            ->whereNotIn('users.id', $excludeIds)
            ->where(function ($q) {
                $q->whereNull('users.role')->orWhereNotIn('users.role', ['admin', 'super_admin']);
            });

        if (Schema::hasColumn('users', 'is_locked')) {
            $query->where(fn ($q) => $q->whereNull('users.is_locked')->orWhere('users.is_locked', false));
        }

        if (Schema::hasTable('user_availabilities')) {
            $query->join('user_availabilities', 'users.id', '=', 'user_availabilities.user_id')
                ->where('user_availabilities.is_online', true)
                ->where('user_availabilities.availability', 'available')
                ->where('user_availabilities.last_seen', '>=', now()->subMinutes(10))
                ->select('users.*', 'user_availabilities.last_seen as pool_last_seen')
                ->orderByDesc('user_availabilities.last_seen');
        } else {
            if (Schema::hasColumn('users', 'is_online')) {
                $query->where('is_online', true);
            }
            $query->orderByDesc('updated_at');
        }

        $candidates = $query->limit($limit)->get();

        return $candidates->map(function (User $u) use ($host) {
            $promo = $this->promotionalEngine->evaluateEligibility($u, $host);
            return [
                'id' => $u->id,
                'account_id' => $u->account_id ?? (string) $u->id,
                'name' => $u->name ?? trim(($u->first_name ?? '') . ' ' . ($u->last_name ?? '')),
                'avatar' => $u->avatar ?? $u->profile_photo ?? null,
                'country' => $u->country ?? $u->location ?? null,
                'is_online' => true,
                'availability' => 'available',
                'is_zero_balance' => ((int) ($u->coins ?? 0)) <= 0,
                'promotional_eligible' => $promo['eligible'],
                'trial_duration' => $promo['trial_duration'],
                'campaign_name' => $promo['campaign']?->name,
            ];
        });
    }

    /**
     * Host Direct Call to a specific User (supports Zero-Balance Promotional Free Trial).
     */
    public function initiateHostDirectCall(User $host, int $targetUserId, string $callType = 'video'): array
    {
        $settings = PromotionalCallSetting::current();
        $hostConfig = HostSnapshotSetting::forHost($host->id);

        if (!$settings->host_calling_enabled || !$settings->direct_calling_enabled || !$hostConfig->host_calling_enabled || !$hostConfig->direct_calling_enabled) {
            return ['success' => false, 'code' => 403, 'message' => 'Direct host calling is disabled by Admin.'];
        }

        return $this->createHostInitiatedSession($host, $targetUserId, $callType, false);
    }

    /**
     * Host Random Call: Laravel automatically selects an eligible User from Available Pool.
     */
    public function initiateHostRandomCall(User $host, string $callType = 'video'): array
    {
        $settings = PromotionalCallSetting::current();
        $hostConfig = HostSnapshotSetting::forHost($host->id);

        if (!$settings->host_calling_enabled || !$settings->random_calling_enabled || !$hostConfig->host_calling_enabled || !$hostConfig->random_calling_enabled) {
            return ['success' => false, 'code' => 403, 'message' => 'Random host calling is disabled by Admin.'];
        }

        broadcast(new SmartCallRealtimeEvent('HostRandomCallRequested', [
            'host_id' => $host->id,
            'call_type' => $callType,
        ], ["user.{$host->id}"]));

        $available = $this->getAvailableUsersForHost($host, 20);
        if ($available->isEmpty()) {
            return ['success' => false, 'code' => 404, 'message' => 'No available online users found right now.'];
        }

        // Prefer promotional-eligible users first, then any available user
        $promotionalFirst = $available->filter(fn ($u) => $u['promotional_eligible'] === true);
        $picked = $promotionalFirst->isNotEmpty() ? $promotionalFirst->random() : $available->random();

        return $this->createHostInitiatedSession($host, (int) $picked['id'], $callType, true);
    }

    /**
     * Atomic creation of a Host-Initiated Call Session (never checks user wallet before promotional trial).
     */
    private function createHostInitiatedSession(User $host, int $targetUserId, string $callType, bool $isRandom): array
    {
        if ($host->id === $targetUserId) {
            return ['success' => false, 'code' => 422, 'message' => 'You cannot call yourself.'];
        }

        $targetUser = User::find($targetUserId);
        if (!$targetUser) {
            return ['success' => false, 'code' => 404, 'message' => 'Target user not found.'];
        }

        if (in_array($targetUserId, $this->getBlockedUserIds($host->id), true)) {
            return ['success' => false, 'code' => 403, 'message' => 'This user cannot be called due to block restrictions.'];
        }

        // Check online/available status
        if (Schema::hasTable('user_availabilities')) {
            $avail = DB::table('user_availabilities')->where('user_id', $targetUserId)->first();
            if ($avail && (!$avail->is_online || $avail->availability !== 'available')) {
                return ['success' => false, 'code' => 409, 'message' => 'User is currently offline or busy.'];
            }
        }

        // Repeat call cooldown check
        $settings = PromotionalCallSetting::current();
        $recentSameUser = CallSession::where('caller_id', $host->id)
            ->where('receiver_id', $targetUserId)
            ->where('is_host_initiated', true)
            ->where('created_at', '>=', now()->subMinutes(max(1, (int) $settings->repeat_call_cooldown_minutes)))
            ->exists();

        if ($recentSameUser) {
            return ['success' => false, 'code' => 429, 'message' => 'Please wait before calling this user again.'];
        }

        // Evaluate Promotional Engine FIRST (Zero-Balance User eligible!)
        $promo = $this->promotionalEngine->evaluateEligibility($targetUser, $host);
        $isPromotional = $promo['eligible'];
        $trialDuration = $promo['trial_duration'];
        $campaign = $promo['campaign'];

        // Only check user balance if NOT eligible for promotional free trial
        if (!$isPromotional && ((int) ($targetUser->coins ?? 0)) < (int) $settings->minimum_wallet_balance) {
            return [
                'success' => false,
                'code' => 402,
                'message' => 'User has no remaining free trials and insufficient coins for a paid call.',
            ];
        }

        // Atomic lock: only ONE active call assignment per user at any moment
        $lock = Cache::lock("smart_call_assign_user_{$targetUserId}", 10);
        if (!$lock->get()) {
            return ['success' => false, 'code' => 409, 'message' => 'User is already being assigned a call.'];
        }

        try {
            $alreadyInCall = CallSession::whereIn('status', ['initiated', 'ringing', 'connected'])
                ->where('created_at', '>=', now()->subHours(2))
                ->where(function ($q) use ($targetUserId, $host) {
                    $q->where('caller_id', $targetUserId)
                      ->orWhere('receiver_id', $targetUserId)
                      ->orWhere('caller_id', $host->id)
                      ->orWhere('receiver_id', $host->id);
                })->exists();

            if ($alreadyInCall) {
                return ['success' => false, 'code' => 409, 'message' => 'Either Host or User already has an active call.'];
            }

            $callUuid = (string) Str::uuid();
            $channelName = 'smart_call_' . $host->id . '_' . $targetUserId . '_' . time();
            $ratePerMin = (int) ($host->video_call_rate ?? $settings->per_minute_coin_rate ?? 100);
            if ($ratePerMin <= 0) {
                $ratePerMin = (int) $settings->per_minute_coin_rate;
            }

            $session = CallSession::create([
                'call_uuid' => $callUuid,
                'caller_id' => $host->id,
                'receiver_id' => $targetUser->id,
                'campaign_id' => $campaign?->id,
                'channel_name' => $channelName,
                'call_type' => $callType === 'audio' ? 'audio' : 'video',
                'status' => 'ringing',
                'rate_per_minute' => $ratePerMin,
                'is_free_trial' => $isPromotional,
                'is_host_initiated' => true,
                'is_promotional' => $isPromotional,
                'is_caller_free' => true, // Host NEVER charged coins for initiating promotional/host call
                'charged_user_id' => $targetUser->id,
                'free_duration_seconds' => $trialDuration,
                'trial_duration' => $trialDuration,
                'started_at' => now(),
                'is_random_match' => $isRandom,
            ]);

            // Mark both busy in availability pool
            $this->setPoolStatus($host->id, 'busy');
            $this->setPoolStatus($targetUser->id, 'busy');

            if ($isPromotional && $campaign) {
                $this->promotionalEngine->assignTrialToCall($session, $campaign, $targetUser, $host, $trialDuration);
            }

            $payload = [
                'call_id' => $session->id,
                'call_session_id' => $session->id,
                'call_uuid' => $session->call_uuid,
                'channel_name' => $session->channel_name,
                'call_type' => $session->call_type,
                'is_host_initiated' => true,
                'is_promotional' => $isPromotional,
                'is_free_trial' => $isPromotional,
                'trial_duration' => $trialDuration,
                'free_duration_seconds' => $trialDuration,
                'campaign_id' => $campaign?->id,
                'campaign_name' => $campaign?->name,
                'rate_per_minute' => $ratePerMin,
                'caller' => [
                    'id' => $host->id,
                    'account_id' => $host->account_id ?? (string) $host->id,
                    'name' => $host->name ?? 'Host',
                    'avatar' => $host->avatar ?? $host->profile_photo ?? null,
                ],
                'receiver' => [
                    'id' => $targetUser->id,
                    'account_id' => $targetUser->account_id ?? (string) $targetUser->id,
                    'name' => $targetUser->name ?? 'User',
                    'avatar' => $targetUser->avatar ?? $targetUser->profile_photo ?? null,
                ],
            ];

            broadcast(new SmartCallRealtimeEvent('IncomingCallReceived', $payload, ["user.{$targetUser->id}", "user.{$host->id}"]));

            return [
                'success' => true,
                'code' => 200,
                'message' => $isPromotional
                    ? "Promotional Free Trial call initiated ({$trialDuration}s)."
                    : 'Host video call initiated.',
                'data' => $payload,
            ];
        } finally {
            $lock->release();
        }
    }

    /**
     * User accepts the Host-initiated call -> Free Trial timer starts using server-assigned duration.
     */
    public function acceptCall(CallSession $session, User $user): array
    {
        if ((int) $session->receiver_id !== (int) $user->id && (int) $session->caller_id !== (int) $user->id) {
            return ['success' => false, 'code' => 403, 'message' => 'Unauthorized for this call session.'];
        }

        if (in_array($session->status, ['ended', 'rejected', 'cancelled', 'missed'], true)) {
            return ['success' => false, 'code' => 409, 'message' => 'Call session is no longer active.'];
        }

        if ($session->status !== 'connected') {
            $session->update([
                'status' => 'connected',
                'answered_at' => now(),
            ]);
        }

        if ($session->is_promotional && $session->trial_duration > 0) {
            $this->promotionalEngine->markTrialStarted($session);
        }

        $payload = [
            'call_id' => $session->id,
            'call_session_id' => $session->id,
            'call_uuid' => $session->call_uuid,
            'channel_name' => $session->channel_name,
            'status' => 'connected',
            'is_free_trial' => (bool) $session->is_free_trial,
            'is_promotional' => (bool) $session->is_promotional,
            'trial_duration' => (int) ($session->trial_duration ?: $session->free_duration_seconds),
            'free_duration_seconds' => (int) ($session->trial_duration ?: $session->free_duration_seconds),
            'rate_per_minute' => (int) $session->rate_per_minute,
            'user_coins' => (int) ($user->coins ?? 0),
        ];

        broadcast(new SmartCallRealtimeEvent('CallAccepted', $payload, ["user.{$session->caller_id}", "user.{$session->receiver_id}"]));

        return ['success' => true, 'code' => 200, 'data' => $payload];
    }

    /**
     * Server-controlled Billing Heartbeat / Trial-to-Paid Transition.
     * NEVER deducts coins during promotional Free Trial.
     * Uses DB transaction lock + idempotency key to prevent duplicate deductions.
     */
    public function processBillingTick(CallSession $session, int $elapsedSeconds, string $idempotencyKey): array
    {
        if ($session->status !== 'connected') {
            return ['success' => false, 'code' => 409, 'action' => 'end', 'message' => 'Call is not connected.'];
        }

        $settings = PromotionalCallSetting::current();
        $trialLimit = $session->is_promotional ? (int) ($session->trial_duration ?: $session->free_duration_seconds) : 0;

        // Still inside Platform-Sponsored Free Trial -> 0 coin deduction!
        if ($trialLimit > 0 && $elapsedSeconds < $trialLimit) {
            $session->update(['duration_seconds' => max($session->duration_seconds, $elapsedSeconds)]);
            return [
                'success' => true,
                'code' => 200,
                'phase' => 'free_trial',
                'trial_remaining_seconds' => max(0, $trialLimit - $elapsedSeconds),
                'coins_deducted' => 0,
                'action' => 'continue',
            ];
        }

        // Free trial just expired -> broadcast FreeTrialEnded once
        $trialEndKey = "smart_call_trial_ended_{$session->id}";
        if ($trialLimit > 0 && Cache::add($trialEndKey, true, now()->addHours(2))) {
            broadcast(new SmartCallRealtimeEvent('FreeTrialEnded', [
                'call_session_id' => $session->id,
                'call_uuid' => $session->call_uuid,
                'trial_duration' => $trialLimit,
            ], ["user.{$session->caller_id}", "user.{$session->receiver_id}"]));
        }

        // Idempotency guard against duplicate billing ticks
        $idemCacheKey = "smart_call_bill_{$session->id}_{$idempotencyKey}";
        if (!Cache::add($idemCacheKey, true, now()->addHours(2))) {
            return [
                'success' => true,
                'code' => 200,
                'phase' => 'paid',
                'action' => 'continue',
                'duplicate_ignored' => true,
            ];
        }

        $chargedUserId = (int) ($session->charged_user_id ?: ($session->is_host_initiated ? $session->receiver_id : $session->caller_id));
        $hostId = (int) ($session->is_host_initiated ? $session->caller_id : $session->receiver_id);
        $intervalSeconds = max(10, (int) $settings->billing_interval_seconds);
        $ratePerMinute = max(1, (int) ($session->rate_per_minute ?: $settings->per_minute_coin_rate));
        $tickCost = (int) ceil(($ratePerMinute * $intervalSeconds) / 60);

        return DB::transaction(function () use ($session, $chargedUserId, $hostId, $tickCost, $intervalSeconds, $elapsedSeconds, $trialLimit, $settings) {
            $payer = User::where('id', $chargedUserId)->lockForUpdate()->first();
            $host = User::where('id', $hostId)->lockForUpdate()->first();

            if (!$payer || ((int) ($payer->coins ?? 0)) < $tickCost) {
                broadcast(new SmartCallRealtimeEvent('InsufficientBalance', [
                    'call_session_id' => $session->id,
                    'call_uuid' => $session->call_uuid,
                    'user_id' => $chargedUserId,
                    'required_coins' => $tickCost,
                    'current_coins' => (int) ($payer->coins ?? 0),
                    'recharge_continuation_enabled' => (bool) $settings->recharge_continuation_enabled,
                ], ["user.{$chargedUserId}", "user.{$hostId}"]));

                return [
                    'success' => false,
                    'code' => 402,
                    'phase' => 'insufficient_balance',
                    'action' => 'deposit_required',
                    'required_coins' => $tickCost,
                    'current_coins' => (int) ($payer->coins ?? 0),
                    'recharge_continuation_enabled' => (bool) $settings->recharge_continuation_enabled,
                    'message' => 'Free trial ended. Deposit required to continue paid video call.',
                ];
            }

            $isFirstPaidTick = ((int) $session->coins_deducted) === 0;

            $payer->coins = (int) $payer->coins - $tickCost;
            $payer->save();

            $hostShare = (int) floor(($tickCost * (int) $settings->host_commission_percent) / 100);
            $adminShare = max(0, $tickCost - $hostShare);

            if ($host && $hostShare > 0) {
                $host->beans = (int) ($host->beans ?? 0) + $hostShare;
                $host->save();
            }

            $paidSecs = max(0, $elapsedSeconds - $trialLimit);
            $session->update([
                'duration_seconds' => max($session->duration_seconds, $elapsedSeconds),
                'paid_duration' => max($session->paid_duration, $paidSecs),
                'coins_deducted' => (int) $session->coins_deducted + $tickCost,
                'host_earned_coins' => (int) $session->host_earned_coins + $hostShare,
                'admin_revenue_coins' => (int) $session->admin_revenue_coins + $adminShare,
                'caller_balance_after' => (int) $payer->coins,
            ]);

            if ($isFirstPaidTick) {
                broadcast(new SmartCallRealtimeEvent('PaidCallStarted', [
                    'call_session_id' => $session->id,
                    'call_uuid' => $session->call_uuid,
                    'rate_per_minute' => (int) $session->rate_per_minute,
                    'remaining_coins' => (int) $payer->coins,
                ], ["user.{$chargedUserId}", "user.{$hostId}"]));
            }

            return [
                'success' => true,
                'code' => 200,
                'phase' => 'paid',
                'action' => 'continue',
                'coins_deducted' => $tickCost,
                'remaining_coins' => (int) $payer->coins,
                'interval_seconds' => $intervalSeconds,
            ];
        });
    }

    /**
     * End / Reject / Cancel a Call Session, record immutable promotional cost,
     * release users back to Available Pool, and trigger Automatic Post-Call Chat Follow-up (no duplicates).
     */
    public function endCall(CallSession $session, User $actor, string $endReason = 'ended', ?int $reportedDuration = null): array
    {
        $wasAnswered = $session->answered_at !== null || $session->status === 'connected';
        $finalStatus = match ($endReason) {
            'rejected', 'user_rejected' => 'rejected',
            'cancelled', 'host_cancelled' => 'cancelled',
            'missed', 'timeout' => 'missed',
            default => 'ended',
        };

        $actualSeconds = $reportedDuration ?? ($session->answered_at ? (int) now()->diffInSeconds($session->answered_at) : 0);
        $actualSeconds = max((int) $session->duration_seconds, max(0, $actualSeconds));
        $trialLimit = $session->is_promotional ? (int) ($session->trial_duration ?: $session->free_duration_seconds) : 0;
        $paidSeconds = $wasAnswered ? max((int) $session->paid_duration, max(0, $actualSeconds - $trialLimit)) : 0;

        if (!in_array($session->status, ['ended', 'rejected', 'cancelled', 'missed'], true)) {
            $session->update([
                'status' => $finalStatus,
                'end_reason' => $endReason,
                'ended_at' => now(),
                'duration_seconds' => $actualSeconds,
                'paid_duration' => $paidSeconds,
            ]);
        }

        // Release both users back to available
        $this->setPoolStatus($session->caller_id, 'available');
        $this->setPoolStatus($session->receiver_id, 'available');

        // Finalize promotional usage & immutable cost record
        $promoCost = $this->promotionalEngine->finalizePromotionalCall($session, $actualSeconds, $wasAnswered);

        // Automatic Post-Call Follow-up Chat Message (idempotent — strictly once per call session)
        $followup = $this->dispatchAutomaticFollowupChat($session, $endReason);

        $eventName = $finalStatus === 'rejected' ? 'CallRejected' : 'CallEnded';
        broadcast(new SmartCallRealtimeEvent($eventName, [
            'call_session_id' => $session->id,
            'call_uuid' => $session->call_uuid,
            'status' => $finalStatus,
            'end_reason' => $endReason,
            'actual_duration' => $actualSeconds,
            'conversation_id' => $followup['conversation_id'] ?? null,
            'followup_message' => $followup['message'] ?? null,
            'open_chat' => (bool) ($followup['created'] ?? false),
            'peer_id' => $session->is_host_initiated ? $session->caller_id : $session->receiver_id,
        ], ["user.{$session->caller_id}", "user.{$session->receiver_id}"]));

        return [
            'success' => true,
            'code' => 200,
            'data' => [
                'call_session_id' => $session->id,
                'status' => $finalStatus,
                'end_reason' => $endReason,
                'actual_duration' => $actualSeconds,
                'promotional_cost_id' => $promoCost?->id,
                'conversation_id' => $followup['conversation_id'] ?? null,
                'followup_sent' => (bool) ($followup['created'] ?? false),
                'followup_message' => $followup['message'] ?? null,
            ],
        ];
    }

    /**
     * Create an automatic follow-up message in the existing Chat database (zero duplicates per Call Session).
     */
    private function dispatchAutomaticFollowupChat(CallSession $session, string $endReason): array
    {
        $settings = PromotionalCallSetting::current();
        if (!$settings->auto_followup_chat_enabled) {
            return ['created' => false];
        }

        // Atomic idempotency check on call_sessions.followup_message_sent
        $claimed = CallSession::where('id', $session->id)
            ->where('followup_message_sent', false)
            ->update(['followup_message_sent' => true]);

        if ($claimed === 0) {
            return ['created' => false];
        }

        $hostId = (int) ($session->is_host_initiated ? $session->caller_id : $session->receiver_id);
        $userId = (int) ($session->is_host_initiated ? $session->receiver_id : $session->caller_id);

        $conversation = $this->findOrCreateConversation($hostId, $userId);
        $text = trim((string) $settings->followup_message_template);
        if ($text === '') {
            $text = 'Thanks for connecting on video call! Message me anytime.';
        }

        $message = Message::create([
            'client_uuid' => 'followup_call_' . $session->id,
            'conversation_id' => $conversation->id,
            'call_id' => $session->id,
            'call_session_id' => $session->id,
            'sent_during_call' => false,
            'sender_id' => $hostId,
            'receiver_id' => $userId,
            'message' => $text,
            'type' => 'text',
            'is_read' => false,
        ]);

        if (Schema::hasTable('direct_messages')) {
            DirectMessage::create([
                'conversation_id' => $conversation->id,
                'sender_id' => $hostId,
                'receiver_id' => $userId,
                'message' => $text,
                'type' => 'text',
                'is_read' => false,
            ]);
        }

        $conversation->update([
            'last_message' => $text,
            'last_message_at' => now(),
            'last_message_id' => $message->id,
        ]);

        broadcast(new SmartCallRealtimeEvent('ChatMessageReceived', [
            'conversation_id' => $conversation->id,
            'message_id' => $message->id,
            'call_session_id' => $session->id,
            'sender_id' => $hostId,
            'receiver_id' => $userId,
            'type' => 'text',
            'message' => $text,
            'is_auto_followup' => true,
            'end_reason' => $endReason,
        ], ["user.{$userId}", "user.{$hostId}"]));

        return [
            'created' => true,
            'conversation_id' => $conversation->id,
            'message_id' => $message->id,
            'message' => $text,
        ];
    }

    public function findOrCreateConversation(int $userA, int $userB): Conversation
    {
        $min = min($userA, $userB);
        $max = max($userA, $userB);

        $existing = Conversation::where(function ($q) use ($min, $max) {
            $q->where('user_one', $min)->where('user_two', $max);
        })->orWhere(function ($q) use ($min, $max) {
            $q->where('user_one', $max)->where('user_two', $min);
        })->first();

        if ($existing) {
            return $existing;
        }

        return Conversation::create([
            'user_one' => $min,
            'user_two' => $max,
            'is_group' => false,
            'last_message_at' => now(),
        ]);
    }

    private function setPoolStatus(int $userId, string $availability): void
    {
        if (!Schema::hasTable('user_availabilities')) {
            return;
        }
        DB::table('user_availabilities')
            ->where('user_id', $userId)
            ->update([
                'availability' => $availability,
                'last_seen' => now(),
                'updated_at' => now(),
            ]);
    }

    private function getBlockedUserIds(int $userId): array
    {
        foreach (['user_blocks', 'blocked_users'] as $table) {
            if (Schema::hasTable($table)) {
                $cols = Schema::getColumnListing($table);
                $blockerCol = in_array('blocker_id', $cols, true) ? 'blocker_id' : 'user_id';
                $blockedCol = in_array('blocked_id', $cols, true) ? 'blocked_id' : 'blocked_user_id';
                if (in_array($blockerCol, $cols, true) && in_array($blockedCol, $cols, true)) {
                    $a = DB::table($table)->where($blockerCol, $userId)->pluck($blockedCol)->all();
                    $b = DB::table($table)->where($blockedCol, $userId)->pluck($blockerCol)->all();
                    return array_unique(array_merge($a, $b));
                }
            }
        }
        return [];
    }
}
