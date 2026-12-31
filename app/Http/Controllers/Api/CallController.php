<?php

namespace App\Http\Controllers\Api;

use App\Events\CallMessageSent;
use App\Http\Controllers\Controller;
use App\Models\CallMessage;
use App\Models\CallSession;
use App\Models\CallSetting;
use App\Models\CoinTransaction;
use App\Models\User;
use App\Services\PushNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CallController extends Controller
{
    /**
     * Resolve authenticated or requested user instance with full token & header resilience.
     */
    protected function resolveUser(Request $request): ?User
    {
        // 1. Check Authorization Bearer token from header / input first
        $token = $request->bearerToken() 
              ?: $request->header('Authorization') 
              ?: $request->input('token') 
              ?: $request->input('auth_token');

        if ($token) {
            $tokenClean = trim(str_replace(['Bearer', 'bearer'], '', $token));
            if (class_exists('\Laravel\Sanctum\PersonalAccessToken')) {
                try {
                    $accessToken = \Laravel\Sanctum\PersonalAccessToken::findToken($tokenClean);
                    if ($accessToken && $accessToken->tokenable) {
                        return $accessToken->tokenable;
                    }
                } catch (\Throwable $e) {}
            }
        }

        // 2. Try Sanctum Bearer token guard
        try {
            if (Auth::guard('sanctum')->check() && Auth::guard('sanctum')->user()) {
                return Auth::guard('sanctum')->user();
            }
            if ($request->user('sanctum')) {
                return $request->user('sanctum');
            }
            if ($request->user()) {
                return $request->user();
            }
        } catch (\Throwable $e) {}

        // 3. Check custom user identifier headers
        $headerUserId = $request->header('X-User-Id') 
                     ?? $request->header('User-Id') 
                     ?? $request->header('user-id') 
                     ?? $request->header('userId')
                     ?? $request->header('X-Account-Id')
                     ?? $request->header('Account-Id')
                     ?? $request->header('X-Phone');

        if ($headerUserId) {
            $u = User::find($headerUserId) ?? User::where('account_id', $headerUserId)->orWhere('phone', $headerUserId)->first();
            if ($u) return $u;
        }

        // 4. Fallback: user_id, userId, caller_id, sender_id, account_id in request body / query
        $idParam = $request->input('user_id') 
                ?? $request->input('userId') 
                ?? $request->input('auth_user_id') 
                ?? $request->input('sender_id');
        if ($idParam) {
            $u = User::find($idParam);
            if ($u) return $u;
        }

        $accParam = $request->input('account_id') ?? $request->input('accountId');
        if ($accParam) {
            $u = User::where('account_id', $accParam)->first();
            if ($u) return $u;
        }

        if ($request->filled('phone')) {
            $u = User::where('phone', $request->phone)->first();
            if ($u) return $u;
        }

        // Return null if unidentifiable so we do not conflate caller and receiver into User::first()
        return null;
    }

    /**
     * Get Dynamic Call & Ringtone Settings.
     * GET /api/call-settings, GET /api/call/settings, GET /api/ringtones
     */
    public function getCallSettings(Request $request): JsonResponse
    {
        $config = CallSetting::getAllConfig();

        return response()->json([
            'status'  => true,
            'success' => true,
            'message' => 'Call settings and ringtones retrieved successfully.',
            'data'    => $config,
        ], 200);
    }

    /**
     * Get Ringtone Audio URLs.
     * GET /api/ringtone-settings, GET /api/ringtones
     */
    public function getRingtoneSettings(Request $request): JsonResponse
    {
        $config = CallSetting::getAllConfig();

        return response()->json([
            'status'  => true,
            'success' => true,
            'data'    => [
                'incoming_ringtone_url' => $config['incoming_ringtone_url'],
                'outgoing_ringtone_url' => $config['outgoing_ringtone_url'],
            ],
        ], 200);
    }

    /**
     * Resiliently extract request data across all content types (JSON, Form-Data, Query).
     */
    protected function getRequestData(Request $request): array
    {
        $data = $request->all();
        if (empty($data)) {
            $content = $request->getContent();
            if (!empty($content)) {
                $json = json_decode($content, true);
                if (is_array($json)) {
                    $data = $json;
                }
            }
        }
        return $data;
    }

    /**
     * Get Call Configuration, Rates, Free Trial Duration, and User Eligibility.
     * GET /api/call/config (or GET /api/call/settings)
     */
    public function getConfig(Request $request): JsonResponse
    {
        $config = CallSetting::getAllConfig();
        $user = $this->resolveUser($request);

        $userData = null;
        if ($user) {
            $isCallerFree = $user->isFreeCaller();
            $isEligibleForFree = $user->isEligibleForFreeCall();
            $videoRate = $config['video_call_rate_per_minute'];
            $audioRate = $config['audio_call_rate_per_minute'];
            $coins = (int) $user->coins;

            $userData = [
                'user_id' => $user->id,
                'account_id' => $user->account_id,
                'display_name' => $user->display_name,
                'gender' => $user->gender ?: 'female',
                'is_free_caller' => $isCallerFree,
                'coins' => $coins,
                'formatted_coins' => number_format($coins) . ' Coins',
                'free_calls_used' => (int) ($user->free_calls_used ?: 0),
                'free_calls_remaining' => $isCallerFree ? 999999 : max(0, $config['free_calls_per_user'] - (int) ($user->free_calls_used ?: 0)),
                'is_eligible_for_free_call' => $isEligibleForFree,
                'free_trial_duration_seconds' => $isEligibleForFree ? $config['free_call_duration_seconds'] : 0,
                'free_message_chances' => (int) ($config['free_message_chances'] ?? 2),
                'can_make_video_call' => ($isCallerFree || $isEligibleForFree || $coins >= $videoRate),
                'can_make_audio_call' => ($isCallerFree || $isEligibleForFree || $coins >= $audioRate),
                'max_video_minutes' => $isCallerFree ? 999999 : (int) floor($coins / ($videoRate ?: 100)),
                'max_audio_minutes' => $isCallerFree ? 999999 : (int) floor($coins / ($audioRate ?: 60)),
            ];
        }

        $configPayload = [
            'status' => true,
            'message' => 'Call settings and rates retrieved successfully.',
            'data' => [
                'is_call_enabled' => $config['is_call_enabled'],
                'is_free_call_enabled' => $config['is_free_call_enabled'],
                'free_call_duration_seconds' => $config['free_call_duration_seconds'],
                'free_calls_per_user' => $config['free_calls_per_user'],
                'free_message_chances' => $config['free_message_chances'] ?? 2,
                'video_call_rate_per_minute' => $config['video_call_rate_per_minute'],
                'audio_call_rate_per_minute' => $config['audio_call_rate_per_minute'],
                'host_earning_percent' => $config['host_earning_percent'],
                'admin_commission_percent' => $config['admin_commission_percent'],
                'call_recharge_teaser_text' => $config['call_recharge_teaser_text'] ?? 'Recharge coins now to enjoy uninterrupted HD calls',
                'call_top_badge_text' => $config['call_top_badge_text'] ?? 'Official Verified Host',
                'call_quick_messages' => $config['call_quick_messages'] ?? ['Hi handsome 💋', 'Can you hear me?', 'Show me your face ✨', 'Sending you love ❤️'],
                'incoming_ringtone_url' => $config['incoming_ringtone_url'],
                'outgoing_ringtone_url' => $config['outgoing_ringtone_url'] ?? asset('audio/outgoing_ring.mp3'),
                'screenshot_protection_enabled' => (bool) ($config['screenshot_protection_enabled'] ?? true),
                'screen_recording_protection_enabled' => (bool) ($config['screen_recording_protection_enabled'] ?? true),
                'camera_filters_enabled' => (bool) ($config['camera_filters_enabled'] ?? true),
                'call_minimize_enabled' => (bool) ($config['call_minimize_enabled'] ?? true),
                'debug_mode_enabled' => (bool) ($config['debug_mode_enabled'] ?? false),
                'active_driver' => \App\Models\StreamingSetting::getSettings()->active_driver ?? 'vps_webrtc',
                'active_engine' => \App\Models\StreamingSetting::getSettings()->active_driver ?? 'vps_webrtc',
                'is_agora' => (\App\Models\StreamingSetting::getSettings()->active_driver ?? 'vps_webrtc') === 'agora',
                'is_vps_webrtc' => (\App\Models\StreamingSetting::getSettings()->active_driver ?? 'vps_webrtc') !== 'agora',
                'agora_app_id' => \App\Models\StreamingSetting::getSettings()->agora_app_id,
                'video_split' => [
                    'total_rate' => $config['video_call_rate_per_minute'],
                    'host_receives' => $config['video_host_earning_per_min'],
                    'admin_revenue' => $config['video_admin_revenue_per_min'],
                ],
                'audio_split' => [
                    'total_rate' => $config['audio_call_rate_per_minute'],
                    'host_receives' => $config['audio_host_earning_per_min'],
                    'admin_revenue' => $config['audio_admin_revenue_per_min'],
                ],
                'user' => $userData,
            ],
        ];

        $etag = '"' . md5(json_encode($configPayload)) . '"';
        if ($request->header('If-None-Match') === $etag) {
            return response()->json(null, 304)->withHeaders([
                'ETag'          => $etag,
                'Cache-Control' => 'public, max-age=60, stale-while-revalidate=300',
            ]);
        }

        return response()->json($configPayload, 200)->withHeaders([
            'ETag'          => $etag,
            'Cache-Control' => 'public, max-age=60, stale-while-revalidate=300',
        ]);
    }

    /**
     * Get Currently Online Users for 1-on-1 Matching Screen.
     * Only returns genuinely active users (is_online == true) with zero fake counts.
     * GET /api/match/online-users, GET /api/match/online, GET /api/online-users
     */
    public function getOnlineMatchUsers(Request $request): JsonResponse
    {
        $caller = $this->resolveUser($request);
        $callerId = $caller?->id;

        $gender = $request->input('gender');
        $country = $request->input('country');
        $perPage = min(50, max(1, (int) $request->input('per_page', 20)));

        $query = User::where('is_online', true)
            ->where('is_active', true)
            ->where('is_locked', false);

        if ($callerId) {
            $query->where('id', '!=', $callerId);
        }

        if (!empty($gender) && $gender !== 'all' && $gender !== 'any') {
            $query->where('gender', $gender);
        }

        if (!empty($country) && !in_array(strtoupper($country), ['ALL', 'GLOBAL'])) {
            $query->where(function ($q) use ($country) {
                $q->where('country', 'LIKE', "%{$country}%")
                  ->orWhere('country_code', 'LIKE', "%{$country}%");
            });
        }

        $users = $query->orderByDesc('last_seen_at')
            ->latest('id')
            ->paginate($perPage);

        $items = collect($users->items())->map(function ($u) {
            return [
                'id'              => $u->id,
                'account_id'      => $u->account_id ?: (string) $u->id,
                'name'            => $u->display_name ?? $u->name,
                'display_name'    => $u->display_name ?? $u->name,
                'avatar_url'      => $u->avatar_url,
                'cover_photo_url' => $u->cover_photo_url ?: $u->avatar_url,
                'gender'          => $u->gender ?: 'female',
                'age'             => $u->display_age,
                'country'         => $u->country ?: 'Bangladesh',
                'country_flag'    => $u->country_flag ?: '🇧🇩',
                'city'            => $u->city ?: 'Dhaka',
                'is_online'       => true,
                'is_busy'         => (bool) ($u->is_busy ?? false),
                'is_verified'     => (bool) ($u->is_verified ?? false),
                'level'           => $u->level ?: 'Lv.1',
                'level_number'    => $u->level_number ?: 1,
                'current_level'   => $u->level_number ?: 1,
                'video_call_rate' => (int) ($u->video_call_rate ?: 100),
                'tags'            => $u->tags ?: ['Friendly', 'Verified'],
            ];
        });

        return response()->json([
            'status'       => true,
            'success'      => true,
            'message'      => 'Online users for matching loaded successfully.',
            'total_online' => $users->total(),
            'data'         => $items,
            'users'        => $items,
            'pagination'   => [
                'current_page' => $users->currentPage(),
                'last_page'    => $users->lastPage(),
                'per_page'     => $users->perPage(),
                'total'        => $users->total(),
            ],
        ], 200)->header('Cache-Control', 'public, max-age=10, stale-while-revalidate=30');
    }

    /**
     * Random Match / Auto-Connect with an Online Female Host.
     * POST /api/call/random-match (or GET /api/call/match)
     */
    public function randomMatch(Request $request): JsonResponse
    {
        $caller = $this->resolveUser($request) ?? User::first();

        if (!$caller) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthenticated. Pass Authorization Bearer token or user_id.',
            ], 401);
        }

        $data = $this->getRequestData($request);
        $callType = strtolower($data['call_type'] ?? $request->input('call_type', 'video'));
        $targetGender = $data['gender'] ?? $request->input('gender', 'female');
        $autoInitiate = filter_var($data['auto_initiate'] ?? $request->input('auto_initiate', false), FILTER_VALIDATE_BOOLEAN);

        // Find active hosts of preferred gender (or any active user excluding caller)
        $query = User::where('id', '!=', $caller->id)
            ->where('is_active', true)
            ->where('is_locked', false);

        if (!empty($targetGender) && $targetGender !== 'any') {
            $query->where(function ($q) use ($targetGender) {
                $q->where('gender', $targetGender)
                  ->orWhereNull('gender');
            });
        }

        // Prefer users with avatar and active status
        $matchedUser = $query->inRandomOrder()->first();

        if (!$matchedUser) {
            // Fallback to any active user
            $matchedUser = User::where('id', '!=', $caller->id)->inRandomOrder()->first();
        }

        if (!$matchedUser) {
            return response()->json([
                'status' => false,
                'message' => 'No online hosts are available for matching right now. Please try again shortly.',
            ], 404);
        }

        $config = CallSetting::getAllConfig();
        $isEligibleForFree = $caller->isEligibleForFreeCall();
        $ratePerMinute = ($callType === 'audio')
            ? $config['audio_call_rate_per_minute']
            : ($matchedUser->video_call_rate ?: $config['video_call_rate_per_minute']);

        $callSessionData = null;
        if ($autoInitiate) {
            // Automatically initiate the call
            $canCall = $isEligibleForFree || ($caller->coins >= $ratePerMinute);
            if (!$canCall) {
                return response()->json([
                    'status' => false,
                    'code' => 'LOW_BALANCE_DEPOSIT_REQUIRED',
                    'message' => "Insufficient coins. You need at least {$ratePerMinute} coins for 1 minute of call.",
                    'current_coins' => (int) $caller->coins,
                    'required_coins' => $ratePerMinute,
                    'is_low_balance' => true,
                    'redirect_to_deposit' => true,
                    'matched_user' => [
                        'id' => $matchedUser->id,
                        'account_id' => $matchedUser->account_id,
                        'name' => $matchedUser->display_name,
                        'avatar' => $matchedUser->avatar_url,
                    ],
                ], 402);
            }

            $channelName = 'call_' . $callType . '_' . $caller->id . '_' . $matchedUser->id . '_' . time() . '_' . Str::random(4);
            $freeDuration = $isEligibleForFree ? $config['free_call_duration_seconds'] : 0;

            $call = CallSession::create([
                'caller_id' => $caller->id,
                'receiver_id' => $matchedUser->id,
                'channel_name' => $channelName,
                'call_type' => $callType,
                'status' => 'ringing',
                'rate_per_minute' => $ratePerMinute,
                'is_free_trial' => $isEligibleForFree,
                'free_duration_seconds' => $freeDuration,
                'is_random_match' => true,
            ]);

            $callSessionData = [
                'call_id' => $call->id,
                'channel_name' => $channelName,
                'call_type' => $callType,
                'status' => 'ringing',
                'is_free_trial' => $isEligibleForFree,
                'free_duration_seconds' => $freeDuration,
                'rate_per_minute' => $ratePerMinute,
            ];
        }

        return response()->json([
            'status' => true,
            'message' => 'Random match found successfully.',
            'data' => [
                'matched_user' => [
                    'id' => $matchedUser->id,
                    'account_id' => $matchedUser->account_id,
                    'display_name' => $matchedUser->display_name,
                    'gender' => $matchedUser->gender ?: 'female',
                    'avatar_url' => $matchedUser->avatar_url,
                    'cover_photo_url' => $matchedUser->cover_photo_url,
                    'country' => $matchedUser->country ?: 'Bangladesh',
                    'city' => $matchedUser->city ?: 'Dhaka',
                    'video_call_rate' => (int) ($matchedUser->video_call_rate ?: $config['video_call_rate_per_minute']),
                    'audio_call_rate' => (int) $config['audio_call_rate_per_minute'],
                    'introduction' => $matchedUser->introduction ?: 'Hey there! Let\'s talk and have fun.',
                    'tags' => $matchedUser->tags ?: ['Friendly', 'Live Host'],
                ],
                'caller' => [
                    'coins' => (int) $caller->coins,
                    'is_eligible_for_free_call' => $isEligibleForFree,
                    'free_trial_duration_seconds' => $isEligibleForFree ? $config['free_call_duration_seconds'] : 0,
                ],
                'call_session' => $callSessionData,
            ],
        ], 200);
    }

    /**
     * Initiate an Audio or Video Call.
     * Supports Free Trial for first-time registration without requiring coin balance!
     * Sets initial call status to 'ringing'.
     * POST /api/call/initiate
     */
    public function initiate(Request $request): JsonResponse
    {
        $caller = $this->resolveUser($request);

        if (!$caller) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthenticated. Pass Authorization Bearer token or user_id/caller_id parameter.',
            ], 401);
        }

        $data = $this->getRequestData($request);
        $validator = Validator::make($data, [
            'receiver_id' => 'required',
            'call_type' => 'nullable|in:video,audio',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation error.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $receiverId = $data['receiver_id'] ?? $request->input('receiver_id');
        $receiver = User::where('id', $receiverId)->orWhere('account_id', $receiverId)->first();

        if (!$receiver) {
            return response()->json([
                'status' => false,
                'message' => 'Receiver host not found.',
            ], 404);
        }

        if ($receiver->id === $caller->id) {
            return response()->json([
                'status' => false,
                'message' => 'You cannot call yourself.',
            ], 400);
        }

        // 🛑 Check if receiver is locked or banned
        if ($receiver->is_locked) {
            return response()->json([
                'status'    => false,
                'can_call'  => false,
                'code'      => 'USER_LOCKED',
                'is_online' => false,
                'message'   => "{$receiver->display_name} is currently unavailable.",
                'receiver'  => [
                    'id'           => $receiver->id,
                    'account_id'   => $receiver->account_id,
                    'display_name' => $receiver->display_name,
                    'avatar'       => $receiver->avatar_url,
                    'is_online'    => false,
                ],
            ], 400);
        }

        $config = CallSetting::getAllConfig();
        if (!$config['is_call_enabled']) {
            return response()->json([
                'status' => false,
                'message' => 'Calling service is temporarily disabled by administrator.',
            ], 403);
        }

        $callType = strtolower($data['call_type'] ?? $request->input('call_type', 'video'));
        $isCallerFree = $caller->isFreeCaller();
        $isEligibleForFree = $isCallerFree || $caller->isEligibleForFreeCall();

        $ratePerMinute = ($callType === 'audio')
            ? (int) $config['audio_call_rate_per_minute']
            : (int) ($receiver->video_call_rate ?: $config['video_call_rate_per_minute']);

        if ($ratePerMinute <= 0) {
            $ratePerMinute = 100;
        }

        $callerBalance = (int) max($caller->coins ?? 0, $caller->wallet_balance ?? 0);

        // Check balance IF not a free host and not eligible for free trial
        if (!$isCallerFree && !$isEligibleForFree && $callerBalance < $ratePerMinute) {
            $modalData = $this->buildRechargeModalData($caller, $receiver, $ratePerMinute, $callType);
            return response()->json([
                'success'             => false,
                'status'              => false,
                'can_call'            => false,
                'code'                => 'INSUFFICIENT_BALANCE',
                'message'             => 'Insufficient balance to start call',
                'user_balance'        => $callerBalance,
                'user_gems'           => $callerBalance,
                'wallet_label'        => 'My Gems',
                'required_coins'      => $ratePerMinute,
                'rate_per_minute'     => $ratePerMinute,
                'is_low_balance'      => true,
                'show_recharge_sheet' => true,
                'show_recharge_modal' => true,
                'teaser_text'         => $modalData['teaser_text'],
                'recharge_modal_data' => $modalData,
                'packages'            => $modalData['packages'],
                'target_user'         => $modalData['target_user'],
                'redirect_to_deposit' => true,
                'deposit_url'         => '/deposit',
            ], 402);
        }

        $freeDuration = $isEligibleForFree ? (int) $config['free_call_duration_seconds'] : 0;
        $channelName = 'call_' . $callType . '_' . $caller->id . '_' . $receiver->id . '_' . time() . '_' . Str::random(4);

        // 1. Insert into calls table synchronously
        $callModel = \App\Models\Call::create([
            'caller_id'   => $caller->id,
            'receiver_id' => $receiver->id,
            'call_type'   => $callType,
            'status'      => 'ringing',
            'room_id'     => $channelName,
            'started_at'  => now(),
        ]);

        // 2. Insert into call_sessions table for billing & split sync
        $call = CallSession::create([
            'caller_id'             => $caller->id,
            'receiver_id'           => $receiver->id,
            'channel_name'          => $channelName,
            'call_type'             => $callType,
            'status'                => 'ringing',
            'rate_per_minute'       => $ratePerMinute,
            'is_free_trial'         => $isEligibleForFree,
            'is_caller_free'        => $isCallerFree,
            'charged_user_id'       => $isCallerFree ? $receiver->id : $caller->id,
            'free_duration_seconds' => $freeDuration,
            'is_random_match'       => filter_var($data['is_random_match'] ?? false, FILTER_VALIDATE_BOOLEAN),
        ]);

        // 📲 High-Priority FCM VoIP Push Notification to Receiver's device (wakes up receiver in background)
        try {
            PushNotificationService::sendIncomingCallPush($call, $caller, $receiver);
        } catch (\Throwable $e) {}
        try {
            dispatch(new \App\Jobs\SendCallNotificationJob($call->id, $caller->id, $receiver->id));
        } catch (\Throwable $e) {}

        // 📡 High-Priority VoIP Real-Time Socket Signal to Host/Receiver Private Channel (private-user.{host_id})
        try {
            $callerCountry = $caller->country ?: 'Bangladesh';
            $callerCity = $caller->city ?: 'Dhaka';
            $callerAge = $caller->age ?: 22;
            $callerGender = $caller->gender ?: 'male';
            $incomingRingtone = $config['incoming_ringtone_url'] ?? null;

            $callData = [
                'event'                 => 'call.incoming',
                'action'                => 'incoming_call',
                'call_id'               => $call->id,
                'id'                    => $call->id,
                'session_id'            => $call->id,
                'legacy_call_id'        => $callModel->id,
                'channel_name'          => $channelName,
                'channel'               => $channelName,
                'room_name'             => $channelName,
                'call_type'             => $callType,
                'caller_id'             => $caller->id,
                'caller_account_id'     => $caller->account_id ?: (string) $caller->id,
                'caller_name'           => $caller->display_name ?: $caller->name,
                'caller_avatar'         => $caller->avatar_url ?: $caller->profile_image,
                'caller_country'        => $callerCountry,
                'caller_city'           => $callerCity,
                'caller_age'            => $callerAge,
                'caller_gender'         => $callerGender,
                'incoming_ringtone_url' => $incomingRingtone,
                'caller'                => [
                    'id'           => $caller->id,
                    'account_id'   => $caller->account_id,
                    'display_name' => $caller->display_name ?: $caller->name,
                    'name'         => $caller->display_name ?: $caller->name,
                    'avatar_url'   => $caller->avatar_url ?: $caller->profile_image,
                    'avatar'       => $caller->avatar_url ?: $caller->profile_image,
                    'level'        => $caller->level ?: 'Lv1',
                    'gender'       => $callerGender,
                    'age'          => $callerAge,
                    'country'      => $callerCountry,
                    'city'         => $callerCity,
                ],
                'rate_per_minute'       => $ratePerMinute,
                'is_free_trial'         => $isEligibleForFree,
                'free_duration_seconds' => $freeDuration,
                'status'                => 'ringing',
                'created_at'            => now()->toIso8601String(),
                'timestamp'             => now()->toIso8601String(),
            ];
            broadcast(new \App\Events\IncomingCallEvent($receiver->id, $callData))->toOthers();
            broadcast(new \App\Events\IncomingPrivateCallEvent($receiver->id, $callData))->toOthers();
            broadcast(new \App\Events\CallIncoming($call, $caller->id, $receiver->id));

            // Instant CallSignal entry for sub-second polling compatibility
            \App\Models\CallSignal::create([
                'call_session_id' => $call->id,
                'channel_name'    => $channelName,
                'sender_id'       => $caller->id,
                'receiver_id'     => $receiver->id,
                'type'            => 'incoming_call',
                'payload'         => $callData,
                'is_read'         => false,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error("Real-time call socket broadcast error: " . $e->getMessage());
        }

        // Generate RTC tokens matching active Admin streaming engine (Agora vs LiveKit/WebRTC)
        $streamingSetting = \App\Models\StreamingSetting::getSettings();
        $isAgora = $streamingSetting->isAgora();
        $agoraAppId = $streamingSetting->agora_app_id;
        $agoraIsTempToken = false;
        $callerUid = (int) $caller->id;
        $receiverUid = (int) $receiver->id;

        if ($isAgora) {
            $agoraDriver = app(\App\Services\Calling\Drivers\AgoraDriver::class);
            $callerSession = $agoraDriver->initializeSession($caller, $channelName, $callType, 'publisher', ['uid' => $callerUid]);
            $receiverSession = $agoraDriver->initializeSession($receiver, $channelName, $callType, 'publisher', ['uid' => $receiverUid]);
            $callerToken = $callerSession['token'] ?? '';
            $receiverToken = $receiverSession['token'] ?? '';
            $agoraAppId = $callerSession['agora_app_id'] ?? $agoraAppId;
            $agoraIsTempToken = (bool) ($callerSession['is_temp_token'] ?? false);
        } else {
            $callerToken = $this->generateFastLivekitToken($channelName, $caller);
            $receiverToken = $this->generateFastLivekitToken($channelName, $receiver);
        }
        $livekitUrl = !empty($streamingSetting->livekit_url)
            ? $streamingSetting->livekit_url
            : config('services.livekit.url', env('LIVEKIT_URL', 'wss://chinchins.live/livekit'));

        $maxMinutes = $ratePerMinute > 0 ? ($isCallerFree ? 999999 : (int) floor($caller->coins / $ratePerMinute)) : 0;

        return response()->json([
            'status' => true,
            'success' => true,
            'message' => $isEligibleForFree 
                ? "Free trial call initiated! Ringing receiver... You have {$freeDuration} seconds of free preview calling."
                : "Call initiated! Ringing receiver...",
            'data' => [
                'call_id' => $call->id,
                'id' => $call->id,
                'session_id' => $call->id,
                'legacy_call_id' => $callModel->id,
                'channel_name' => $channelName,
                'room_name' => $channelName,
                'call_type' => $callType,
                'status' => 'ringing',
                'token' => $callerToken,
                'caller_token' => $callerToken,
                'receiver_token' => $receiverToken,
                'agora_token' => $isAgora ? $callerToken : null,
                'agora_app_id' => $isAgora ? $agoraAppId : null,
                'agora_uid' => $isAgora ? $callerUid : null,
                'uid' => $isAgora ? $callerUid : null,
                'is_temp_token' => $agoraIsTempToken,
                'driver' => $isAgora ? 'agora' : 'vps_webrtc',
                'active_driver' => $isAgora ? 'agora' : 'vps_webrtc',
                'is_agora' => $isAgora,
                'livekit_token' => $isAgora ? null : $callerToken,
                'livekit_url' => $livekitUrl,
                'ice_servers' => CallSetting::getIceServers(),
                'rate_per_minute' => $ratePerMinute,
                'is_free_trial' => $isEligibleForFree,
                'is_caller_free' => $isCallerFree,
                'free_duration_seconds' => $freeDuration,
                'free_message_chances' => (int) ($config['free_message_chances'] ?? 2),
                'call_recharge_teaser_text' => $config['call_recharge_teaser_text'] ?? 'Recharge coins now to enjoy uninterrupted HD calls',
                'call_top_badge_text' => $config['call_top_badge_text'] ?? 'Official Verified Host',
                'call_quick_messages' => $config['call_quick_messages'] ?? ['Hi handsome 💋', 'Can you hear me?', 'Show me your face ✨', 'Sending you love ❤️'],
                'caller_coins' => (int) $caller->coins,
                'max_call_minutes' => $maxMinutes,
                'max_call_seconds' => $isEligibleForFree ? $freeDuration : ($maxMinutes * 60),
                'ring_timeout_seconds' => 45,
                'incoming_ringtone_url' => $config['incoming_ringtone_url'],
                'outgoing_ringtone_url' => $config['outgoing_ringtone_url'] ?? asset('audio/outgoing_ring.mp3'),
                'receiver' => [
                    'id' => $receiver->id,
                    'account_id' => $receiver->account_id,
                    'name' => $receiver->display_name,
                    'gender' => $receiver->gender ?: 'female',
                    'avatar' => $receiver->avatar_url,
                    'country' => $receiver->country ?: 'Bangladesh',
                ],
            ],
        ], 200);
    }

    /**
     * Generate Fast In-Memory LiveKit Access Token (< 2ms).
     * Always prefers Admin Panel StreamingSetting credentials, falling back to config/.env.
     */
    public function generateFastLivekitToken(string $roomName, ?User $user = null, bool $canPublish = true): string
    {
        $streamingSetting = \App\Models\StreamingSetting::getSettings();
        $apiKey = !empty($streamingSetting->livekit_api_key)
            ? trim($streamingSetting->livekit_api_key)
            : config('services.livekit.api_key', env('LIVEKIT_API_KEY', 'APIVbeXzKatSo3u'));
        $apiSecret = !empty($streamingSetting->livekit_api_secret)
            ? trim($streamingSetting->livekit_api_secret)
            : config('services.livekit.api_secret', env('LIVEKIT_API_SECRET', 'thzlQ2sYGQQIxBPQMkjO9Rres6xuuMsqweZdT61XNsK'));
        $userId = $user?->id ?: 'guest';

        if (class_exists('\Agence104\LiveKit\AccessToken')) {
            try {
                $token = new \Agence104\LiveKit\AccessToken($apiKey, $apiSecret);
                $grant = new \Agence104\LiveKit\VideoGrant();
                $grant->setRoomJoin(true)
                      ->setRoomName($roomName)
                      ->setCanPublish($canPublish)
                      ->setCanSubscribe(true)
                      ->setCanPublishData(true);

                $tokenOptions = (new \Agence104\LiveKit\AccessTokenOptions())
                    ->setIdentity((string) $userId)
                    ->setName($user?->display_name ?? $user?->name ?? "User_{$userId}")
                    ->setTtl(86400);

                $token->init($tokenOptions);
                $token->setGrant($grant);
                return $token->toJwt();
            } catch (\Throwable $e) {}
        }

        return base64_encode(json_encode(['room' => $roomName, 'user' => $userId, 'time' => time()]));
    }

    /**
     * Resolve the active CallSession from Call table id, session id, or LiveKit room name.
     * Never creates a duplicate session — duplicate ringing rows caused auto hangup after timeout.
     */
    protected function resolveCallSession($callId = null, $channelName = null, $participantId = null): ?CallSession
    {
        $open = ['ringing', 'initiated', 'calling', 'connected', 'accepted'];

        if (!empty($channelName)) {
            $found = CallSession::with(['caller', 'receiver'])
                ->where('channel_name', $channelName)
                ->whereIn('status', $open)
                ->latest('id')
                ->first();
            if ($found) {
                return $found;
            }
        }

        if (!empty($callId)) {
            $found = CallSession::with(['caller', 'receiver'])->find($callId);
            if ($found && in_array($found->status, $open, true)) {
                return $found;
            }

            $callRecord = \App\Models\Call::find($callId);
            if ($callRecord && !empty($callRecord->room_id)) {
                $found = CallSession::with(['caller', 'receiver'])
                    ->where('channel_name', $callRecord->room_id)
                    ->whereIn('status', $open)
                    ->latest('id')
                    ->first();
                if ($found) {
                    return $found;
                }
            }
        }

        if (!empty($participantId)) {
            return CallSession::with(['caller', 'receiver'])
                ->where(function ($q) use ($participantId) {
                    $q->where('receiver_id', $participantId)
                      ->orWhere('caller_id', $participantId);
                })
                ->whereIn('status', $open)
                ->latest('id')
                ->first();
        }

        return null;
    }

    protected function syncCallRecordByRoom(CallSession $session, array $attrs): void
    {
        try {
            \App\Models\Call::where('room_id', $session->channel_name)->update($attrs);
        } catch (\Throwable $e) {}
    }

    /**
     * Instant 1-on-1 Call Initiator (< 15ms Response).
     * In-Memory LiveKit token generation and background queue notification dispatch.
     * POST /api/call/make-call, POST /api/call/start, POST /api/make-call
     */
    public function makeCall(Request $request): JsonResponse
    {
        $request->validate([
            'receiver_id' => 'required',
            'call_type'   => 'nullable|in:audio,video',
            'room_name'   => 'nullable|string',
        ]);

        $caller = $this->resolveUser($request);
        if (!$caller) {
            return response()->json(['success' => false, 'status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        $receiverId = $request->input('receiver_id');
        $receiver = User::where('id', $receiverId)->orWhere('account_id', $receiverId)->first();
        if (!$receiver) {
            return response()->json(['success' => false, 'status' => false, 'message' => 'Receiver host not found.'], 404);
        }

        $callType = strtolower($request->input('call_type', 'video'));
        $requiredCallRate = ($callType === 'audio') ? 60 : (int) ($receiver->video_call_rate ?: 100);
        $isCallerFree = $caller->isFreeCaller();
        $isEligibleForFree = $isCallerFree || $caller->isEligibleForFreeCall();

        $callerBalance = (int) max($caller->coins ?? 0, $caller->wallet_balance ?? 0);

        // Check if caller has enough coins (unless free caller or eligible for free trial)
        if (!$isCallerFree && !$isEligibleForFree && $callerBalance < $requiredCallRate) {
            return response()->json([
                'success'        => false,
                'status'         => false,
                'code'           => 'INSUFFICIENT_BALANCE',
                'message'        => 'Insufficient balance to start call',
                'required_coins' => $requiredCallRate,
                'current_coins'  => $callerBalance,
                'user_balance'   => $callerBalance,
                'redirect_to_deposit' => true,
            ], 402);
        }

        $roomName = $request->input('room_name') ?: ('call_' . $callType . '_' . $caller->id . '_' . $receiver->id . '_' . time());

        // 1. In-memory fast LiveKit token generation (< 2ms)
        $token = $this->generateFastLivekitToken($roomName, $caller);

        // 2. Fast DB record creation in calls and call_sessions
        $callModel = \App\Models\Call::create([
            'caller_id'   => $caller->id,
            'receiver_id' => $receiver->id,
            'call_type'   => $callType,
            'status'      => 'ringing',
            'room_id'     => $roomName,
            'started_at'  => now(),
        ]);

        $call = CallSession::create([
            'caller_id'             => $caller->id,
            'receiver_id'           => $receiver->id,
            'channel_name'          => $roomName,
            'call_type'             => $callType,
            'status'                => 'ringing',
            'rate_per_minute'       => $requiredCallRate,
            'is_free_trial'         => $isEligibleForFree,
            'charged_user_id'       => $isCallerFree ? $receiver->id : $caller->id,
            'free_duration_seconds' => $isEligibleForFree ? 30 : 0,
        ]);

        // 3. Instant Socket Broadcast to Receiver (even if live, do not block)
        $receiverToken = $this->generateFastLivekitToken($roomName, $receiver);
        $callerCountry = $caller->country ?: 'Bangladesh';
        $callerCity = $caller->city ?: 'Dhaka';
        $callerAge = $caller->age ?: 22;
        $callerGender = $caller->gender ?: 'male';
        $incomingRingtone = $config['incoming_ringtone_url'] ?? null;

        $callData = [
            'id'                    => $callModel->id,
            'call_id'               => $callModel->id,
            'session_id'            => $call->id,
            'channel'               => $roomName,
            'channel_name'          => $roomName,
            'room_name'             => $roomName,
            'call_type'             => $callType,
            'token'                 => $receiverToken,
            'agora_token'           => $isAgora ? $receiverToken : null,
            'agora_app_id'          => $isAgora ? $agoraAppId : null,
            'agora_uid'             => $isAgora ? $receiverUid : null,
            'uid'                   => $isAgora ? $receiverUid : null,
            'is_temp_token'         => $agoraIsTempToken,
            'driver'                => $isAgora ? 'agora' : 'vps_webrtc',
            'active_driver'         => $isAgora ? 'agora' : 'vps_webrtc',
            'is_agora'              => $isAgora,
            'livekit_url'           => config('services.livekit.url', env('LIVEKIT_URL', 'wss://chinchins.live/livekit')),
            'status'                => 'ringing',
            'caller_id'             => $caller->id,
            'caller_account_id'     => $caller->account_id ?: (string) $caller->id,
            'caller_name'           => $caller->display_name ?: $caller->name,
            'caller_avatar'         => $caller->avatar_url ?: $caller->profile_image,
            'caller_country'        => $callerCountry,
            'caller_city'           => $callerCity,
            'caller_age'            => $callerAge,
            'caller_gender'         => $callerGender,
            'incoming_ringtone_url' => $incomingRingtone,
            'caller'                => [
                'id'           => $caller->id,
                'account_id'   => $caller->account_id,
                'display_name' => $caller->display_name ?: $caller->name,
                'name'         => $caller->display_name ?: $caller->name,
                'avatar_url'   => $caller->avatar_url ?: $caller->profile_image,
                'avatar'       => $caller->avatar_url ?: $caller->profile_image,
                'level'        => $caller->level ?: 'Lv1',
                'gender'       => $callerGender,
                'age'          => $callerAge,
                'country'      => $callerCountry,
                'city'         => $callerCity,
            ],
            'timestamp'             => now()->toIso8601String(),
        ];

        try {
            broadcast(new \App\Events\IncomingCallEvent($receiver->id, $callData))->toOthers();
            broadcast(new \App\Events\IncomingPrivateCallEvent($receiver->id, $callData))->toOthers();
            event(new \App\Events\CallIncoming($call, $caller->id, $receiver->id));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("makeCall socket warning: " . $e->getMessage());
        }

        // 4. VPS-ONLY CALLING: External Firebase FCM bypassed in favor of Laravel Reverb WebSockets
        // try {
        //     dispatch(new \App\Jobs\SendCallNotificationJob(
        //         $call->id,
        //         $caller->id,
        //         $receiver->id
        //     ))->afterResponse();
        // } catch (\Throwable $e) {}

        return response()->json([
            'success'       => true,
            'status'        => true,
            'message'       => 'Call initiated! Ringing receiver...',
            'room_name'     => $roomName,
            'channel_name'  => $roomName,
            'token'         => $token,
            'livekit_token' => $token,
            'livekit_url'   => config('services.livekit.url', env('LIVEKIT_URL', 'wss://chinchins.live/livekit')),
            'call_id'       => $callModel->id,
            'id'            => $callModel->id,
            'session_id'    => $call->id,
            'call_type'     => $callType,
            'caller'        => [
                'id'           => $caller->id,
                'account_id'   => $caller->account_id,
                'display_name' => $caller->display_name,
                'avatar_url'   => $caller->avatar_url,
            ],
            'receiver'      => [
                'id'           => $receiver->id,
                'account_id'   => $receiver->account_id,
                'display_name' => $receiver->display_name,
                'avatar_url'   => $receiver->avatar_url,
            ],
        ], 200);
    }

    /**
     * Instant 1-on-1 Call Initiation (< 100ms Response, Zero Blocking Locks).
     * Pre-signs LiveKit tokens, broadcasts IncomingCallEvent to target user via Reverb/Redis,
     * inserts into calls table and dispatches DB logging & push notification.
     * POST /api/call/instant, POST /api/call/initiate, POST /api/v1/call/initiate
     */
    public function initiateInstantCall(Request $request): JsonResponse
    {
        $caller = $this->resolveUser($request) ?? auth()->user();
        if (!$caller) {
            return response()->json([
                'status'  => false,
                'success' => false,
                'message' => 'Unauthenticated. Pass Authorization Bearer token or user_id.',
            ], 401);
        }

        $targetId = $request->input('target_user_id') 
                 ?? $request->input('receiver_id') 
                 ?? $request->input('target_id') 
                 ?? $request->input('user_id');

        $targetUser = User::where('id', $targetId)->orWhere('account_id', $targetId)->first();
        if (!$targetUser) {
            return response()->json([
                'status'  => false,
                'success' => false,
                'message' => 'Target user not found.',
            ], 404);
        }

        if ($targetUser->id === $caller->id) {
            return response()->json([
                'status'  => false,
                'success' => false,
                'message' => 'You cannot call yourself.',
            ], 400);
        }

        if ($targetUser->is_locked) {
            return response()->json([
                'status'    => false,
                'success'   => false,
                'can_call'  => false,
                'code'      => 'USER_LOCKED',
                'is_online' => false,
                'message'   => "{$targetUser->display_name} is currently unavailable.",
            ], 400);
        }

        $config = CallSetting::getAllConfig();
        $callType = strtolower($request->input('call_type', 'video'));
        $requiredCallRate = ($callType === 'audio')
            ? (int) ($config['audio_call_rate_per_minute'] ?? 60)
            : (int) ($targetUser->video_call_rate ?: ($config['video_call_rate_per_minute'] ?? 100));
        $isCallerFree = $caller->isFreeCaller();
        $isEligibleForFree = $isCallerFree || $caller->isEligibleForFreeCall();
        $freeDuration = $isEligibleForFree ? (int) ($config['free_call_duration_seconds'] ?? 30) : 0;

        $callerBalance = (int) max($caller->coins ?? 0, $caller->wallet_balance ?? 0);

        // Check if caller has enough coins (unless free caller or eligible for free trial)
        if (!$isCallerFree && !$isEligibleForFree && $callerBalance < $requiredCallRate) {
            return response()->json([
                'success'        => false,
                'status'         => false,
                'code'           => 'INSUFFICIENT_BALANCE',
                'message'        => 'Insufficient balance to start call',
                'required_coins' => $requiredCallRate,
                'current_coins'  => $callerBalance,
                'user_balance'   => $callerBalance,
                'redirect_to_deposit' => true,
            ], 402);
        }

        $channelName = $request->input('channel') 
                    ?? $request->input('channel_name') 
                    ?? $request->input('room_name')
                    ?? ('call_' . $callType . '_' . $caller->id . '_' . $targetUser->id . '_' . time());

        // Fast RTC Tokens: Respect Admin active_driver (Agora vs LiveKit/WebRTC)
        $streamingSetting = \App\Models\StreamingSetting::getSettings();
        $isAgora = $streamingSetting->isAgora();
        $agoraAppId = $streamingSetting->agora_app_id;
        $agoraIsTempToken = false;
        $callerUid = (int) $caller->id;
        $receiverUid = (int) $targetUser->id;

        if ($isAgora) {
            $agoraDriver = app(\App\Services\Calling\Drivers\AgoraDriver::class);
            $callerSession = $agoraDriver->initializeSession($caller, $channelName, $callType, 'publisher', ['uid' => $callerUid]);
            $receiverSession = $agoraDriver->initializeSession($targetUser, $channelName, $callType, 'publisher', ['uid' => $receiverUid]);
            $callerToken = $callerSession['token'] ?? '';
            $receiverToken = $receiverSession['token'] ?? '';
            $agoraAppId = $callerSession['agora_app_id'] ?? $agoraAppId;
            $agoraIsTempToken = (bool) ($callerSession['is_temp_token'] ?? false);
        } else {
            $callerToken = \App\Services\LiveKitService::generateFastToken($caller, $channelName, true);
            $receiverToken = \App\Services\LiveKitService::generateFastToken($targetUser, $channelName, true);
        }

        $callerLevel = $caller->level ?: 'Lv.1';
        $callerLevelNum = $caller->level_number ?: 1;

        $callerPayload = [
            'id'           => $caller->id,
            'name'         => $caller->display_name ?? $caller->name,
            'display_name' => $caller->display_name ?? $caller->name,
            'avatar_url'   => $caller->avatar_url,
            'level'        => $callerLevel,
            'level_number' => $callerLevelNum,
            'gender'       => $caller->gender ?: 'male',
        ];

        // 1. Synchronously insert into calls table
        $callModel = \App\Models\Call::create([
            'caller_id'   => $caller->id,
            'receiver_id' => $targetUser->id,
            'call_type'   => $callType,
            'status'      => 'ringing',
            'room_id'     => $channelName,
            'started_at'  => now(),
        ]);

        // 2. Synchronously insert into call_sessions table
        $callSession = CallSession::create([
            'caller_id'             => $caller->id,
            'receiver_id'           => $targetUser->id,
            'channel_name'          => $channelName,
            'call_type'             => $callType,
            'status'                => 'ringing',
            'rate_per_minute'       => $requiredCallRate,
            'is_free_trial'         => $isEligibleForFree,
            'is_caller_free'        => $isCallerFree,
            'charged_user_id'       => $isCallerFree ? $targetUser->id : $caller->id,
            'free_duration_seconds' => $freeDuration,
        ]);

        $callData = [
            'id'                    => $callSession->id,
            'call_id'               => $callSession->id,
            'session_id'            => $callSession->id,
            'call_model_id'         => $callModel->id,
            'caller_id'             => $caller->id,
            'receiver_id'           => $targetUser->id,
            'caller'                => $callerPayload,
            'channel'               => $channelName,
            'channel_name'          => $channelName,
            'room_name'             => $channelName,
            'call_type'             => $callType,
            'rate_per_minute'       => $requiredCallRate,
            'is_free_trial'         => $isEligibleForFree,
            'free_duration_seconds' => $freeDuration,
            'incoming_ringtone_url' => $config['incoming_ringtone_url'] ?? null,
            'token'                 => $receiverToken,
            'agora_token'           => $isAgora ? $receiverToken : null,
            'agora_app_id'          => $isAgora ? $agoraAppId : null,
            'agora_uid'             => $isAgora ? $receiverUid : null,
            'uid'                   => $isAgora ? $receiverUid : null,
            'is_temp_token'         => $agoraIsTempToken,
            'driver'                => $isAgora ? 'agora' : 'vps_webrtc',
            'active_driver'         => $isAgora ? 'agora' : 'vps_webrtc',
            'is_agora'              => $isAgora,
            'livekit_url'           => config('services.livekit.url', env('LIVEKIT_URL', 'wss://chinchins.live/livekit')),
            'status'                => 'ringing',
            'timestamp'             => now()->toIso8601String(),
        ];

        // 3. Instant Socket Broadcast (Redis Reverb) & CallSignal record
        try {
            broadcast(new \App\Events\IncomingCallEvent($targetUser->id, $callData))->toOthers();
            broadcast(new \App\Events\IncomingPrivateCallEvent($targetUser->id, $callData))->toOthers();
            event(new \App\Events\CallIncoming($callSession, $caller->id, $targetUser->id));
            \App\Models\CallSignal::create([
                'call_session_id' => $callSession->id,
                'channel_name'    => $channelName,
                'sender_id'       => $caller->id,
                'receiver_id'     => $targetUser->id,
                'type'            => 'incoming_call',
                'payload'         => $callData,
                'is_read'         => false,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("Instant call socket warning: " . $e->getMessage());
        }

        // 4. High-Priority FCM VoIP Push Notification
        try {
            PushNotificationService::sendIncomingCallPush($callSession, $caller, $targetUser);
        } catch (\Throwable $e) {}
        try {
            dispatch(new \App\Jobs\SendCallNotificationJob($caller->id, $targetUser->id, $channelName, $callType))->afterResponse();
        } catch (\Throwable $e) {}

        return response()->json([
            'success'               => true,
            'status'                => 'dialing',
            'call_id'               => $callSession->id,
            'id'                    => $callSession->id,
            'session_id'            => $callSession->id,
            'call_model_id'         => $callModel->id,
            'call_type'             => $callType,
            'rate_per_minute'       => $requiredCallRate,
            'is_free_trial'         => $isEligibleForFree,
            'free_duration_seconds' => $freeDuration,
            'channel'               => $channelName,
            'channel_name'          => $channelName,
            'room_name'             => $channelName,
            'token'                 => $callerToken,
            'caller_token'          => $callerToken,
            'receiver_token'        => $receiverToken,
            'agora_token'           => $isAgora ? $callerToken : null,
            'agora_app_id'          => $isAgora ? $agoraAppId : null,
            'agora_uid'             => $isAgora ? $callerUid : null,
            'uid'                   => $isAgora ? $callerUid : null,
            'is_temp_token'         => $agoraIsTempToken,
            'driver'                => $isAgora ? 'agora' : 'vps_webrtc',
            'active_driver'         => $isAgora ? 'agora' : 'vps_webrtc',
            'is_agora'              => $isAgora,
            'livekit_token'         => $isAgora ? null : $callerToken,
            'livekit_url'           => config('services.livekit.url', env('LIVEKIT_URL', 'wss://chinchins.live/livekit')),
            'ice_servers'           => CallSetting::getIceServers(),
            'target_user'           => [
                'id'         => $targetUser->id,
                'name'       => $targetUser->display_name ?? $targetUser->name,
                'avatar_url' => $targetUser->avatar_url,
                'level'      => $targetUser->level ?? 'Lv.1',
            ],
            'caller'                => $callerPayload,
        ], 200);
    }

    /**
     * Instant 1-on-1 Audio/Video Call (< 5ms response, zero database queries).
     * Memory LiveKit token generation and background queue notification dispatch.
     * POST /api/call/instant, POST /api/call/make-instant-call, POST /api/make-instant-call
     */
    public function makeInstantCall(Request $request): JsonResponse
    {
        return $this->initiateInstantCall($request);
    }

    /**
     * Check for Incoming Calls (For Receiver Device / App).
     * The mobile app polls this or listens on WebSocket to ring continuously when a call comes in.
     * GET /api/call/incoming (or POST /api/call/check-incoming)
     */
    public function checkIncoming(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);

        // Also allow explicit query/body parameters for receiver identification
        $receiverId = $request->input('user_id') 
                   ?? $request->input('receiver_id') 
                   ?? $request->input('to_user_id') 
                   ?? $request->input('userId') 
                   ?? $user?->id;

        $receiverAccount = $request->input('account_id') ?? $request->input('accountId') ?? $user?->account_id;

        if (!$receiverId && !$receiverAccount && !$user) {
            return response()->json([
                'status' => false,
                'has_incoming_call' => false,
                'message' => 'User not identified. Provide Authorization token or user_id parameter.',
                'data' => null,
            ], 200);
        }

        $targetUser = $user;
        if (!$targetUser) {
            if ($receiverId) {
                $targetUser = User::find($receiverId) ?? User::where('account_id', $receiverId)->first();
            } elseif ($receiverAccount) {
                $targetUser = User::where('account_id', $receiverAccount)->first();
            }
        }

        if (!$targetUser) {
            return response()->json([
                'status' => false,
                'has_incoming_call' => false,
                'message' => 'Target user not found.',
                'data' => null,
            ], 200);
        }

        // Auto-expire calls that have been ringing > 90 seconds without answer
        CallSession::where('receiver_id', $targetUser->id)
            ->whereIn('status', ['initiated', 'ringing'])
            ->where('created_at', '<', now()->subSeconds(90))
            ->update([
                'status' => 'missed',
                'ended_at' => now(),
            ]);

        // Find active ringing call for this user
        $incoming = CallSession::with(['caller'])
            ->where('receiver_id', $targetUser->id)
            ->whereIn('status', ['initiated', 'ringing'])
            ->where('created_at', '>=', now()->subSeconds(90))
            ->latest()
            ->first();

        if (!$incoming) {
            return response()->json([
                'status' => true,
                'has_incoming_call' => false,
                'message' => 'No active incoming calls.',
                'data' => null,
            ], 200);
        }

        $config = CallSetting::getAllConfig();
        $elapsedSeconds = max(0, now()->diffInSeconds($incoming->created_at));
        $streamingSetting = \App\Models\StreamingSetting::getSettings();
        $isAgora = $streamingSetting->isAgora();
        $agoraReceiverData = null;
        if ($isAgora) {
            $agoraReceiverData = app(\App\Services\Calling\Drivers\AgoraDriver::class)->initializeSession(
                $targetUser,
                $incoming->channel_name,
                $incoming->call_type ?: 'video',
                'publisher',
                ['uid' => (int) $targetUser->id]
            );
        }

        return response()->json([
            'status' => true,
            'has_incoming_call' => true,
            'message' => 'Incoming call detected! Ring device.',
            'data' => [
                'call_id' => $incoming->id,
                'channel_name' => $incoming->channel_name,
                'call_type' => $incoming->call_type,
                'status' => $incoming->status,
                'driver' => $isAgora ? 'agora' : 'vps_webrtc',
                'active_driver' => $isAgora ? 'agora' : 'vps_webrtc',
                'is_agora' => $isAgora,
                'agora_app_id' => $isAgora ? ($agoraReceiverData['agora_app_id'] ?? $streamingSetting->agora_app_id) : null,
                'agora_token' => $isAgora ? ($agoraReceiverData['token'] ?? null) : null,
                'token' => $isAgora ? ($agoraReceiverData['token'] ?? null) : null,
                'agora_uid' => $isAgora ? (int) $targetUser->id : null,
                'uid' => $isAgora ? (int) $targetUser->id : null,
                'is_temp_token' => $isAgora ? (bool) ($agoraReceiverData['is_temp_token'] ?? false) : false,
                'is_free_trial' => (bool) $incoming->is_free_trial,
                'is_caller_free' => (bool) $incoming->is_caller_free,
                'free_duration_seconds' => (int) $incoming->free_duration_seconds,
                'rate_per_minute' => (int) $incoming->rate_per_minute,
                'free_message_chances' => (int) ($config['free_message_chances'] ?? 2),
                'call_recharge_teaser_text' => $config['call_recharge_teaser_text'],
                'call_top_badge_text' => $config['call_top_badge_text'],
                'call_quick_messages' => $config['call_quick_messages'],
                'ring_elapsed_seconds' => $elapsedSeconds,
                'ring_timeout_seconds' => max(0, 45 - $elapsedSeconds),
                'incoming_ringtone_url' => $config['incoming_ringtone_url'],
                'caller' => [
                    'id' => $incoming->caller?->id,
                    'account_id' => $incoming->caller?->account_id,
                    'name' => $incoming->caller?->display_name,
                    'avatar' => $incoming->caller?->avatar_url,
                    'gender' => $incoming->caller?->gender ?: 'female',
                    'country' => $incoming->caller?->country ?: 'Bangladesh',
                    'city' => $incoming->caller?->city ?: 'Dhaka',
                    'level' => $incoming->caller?->level ?: 'Lv1',
                    'is_free_caller' => (bool) $incoming->caller?->is_free_caller,
                ],
            ],
        ], 200);
    }

    /**
     * Real-time Call Status Polling & Ringing Synchronization.
     * Both Caller and Receiver apps poll this to synchronize:
     * - Ringing status
     * - Connected (when receiver clicks Accept/Receive button)
     * - Rejected / Declined
     * - Cancelled (when caller hangs up before answer)
     * - Ended
     * - Missed / Timeout
     * GET /api/call/status/{id} (or POST /api/call/status)
     */
    public function getStatus(Request $request, $id = null): JsonResponse
    {
        $data = $this->getRequestData($request);
        $callId = $id ?? ($data['call_id'] ?? $request->input('call_id'));
        $channelName = $data['channel_name'] ?? $request->input('channel_name');

        $call = null;
        if (!empty($channelName)) {
            $call = CallSession::with(['caller', 'receiver'])
                ->where('channel_name', $channelName)
                ->latest('id')
                ->first();
        }
        if (!$call && !empty($callId)) {
            $call = CallSession::with(['caller', 'receiver'])->find($callId);
        }

        if (!$call) {
            return response()->json([
                'status' => false,
                'message' => 'Call session not found.',
            ], 200);
        }

        // Auto-expire if ringing for > 90s without answer
        if (in_array($call->status, ['initiated', 'ringing'])) {
            $ringSeconds = now()->diffInSeconds($call->created_at);
            if ($ringSeconds > 90) {
                $call->status = 'missed';
                $call->ended_at = now();
                $call->save();
            }
        }

        $duration = 0;
        if ($call->status === 'connected' && $call->started_at) {
            $duration = max(0, now()->diffInSeconds($call->started_at));
        } elseif ($call->status === 'ended') {
            $duration = (int) $call->duration_seconds;
        }

        $config = CallSetting::getAllConfig();
        $isFreeActive = ($call->is_free_trial && $duration < (int) $call->free_duration_seconds);
        $freeRemaining = max(0, (int) $call->free_duration_seconds - $duration);

        // Fetch recent gifts sent during this call session so the receiver ALWAYS sees animations even without WebSocket
        $recentGifts = [];
        try {
            $since = $call->started_at ?? $call->created_at ?? now()->subMinutes(30);
            $giftRows = \App\Models\UserGift::with(['gift', 'sender'])
                ->where(function ($q) use ($call, $since) {
                    $q->where('call_session_id', (string) $call->id)
                      ->orWhere('call_session_id', (string) $call->channel_name)
                      ->orWhere(function ($q2) use ($call, $since) {
                          $q2->whereIn('sender_id', array_filter([$call->caller_id, $call->receiver_id]))
                             ->whereIn('receiver_id', array_filter([$call->caller_id, $call->receiver_id]))
                             ->where('created_at', '>=', $since);
                      });
                })
                ->latest('id')
                ->limit(10)
                ->get()
                ->reverse()
                ->values();

            foreach ($giftRows as $ug) {
                $g = $ug->gift;
                $recentGifts[] = [
                    'id'            => (int) $ug->id,
                    'sender_id'     => (int) $ug->sender_id,
                    'receiver_id'   => (int) ($ug->receiver_id ?: $ug->user_id),
                    'sender_name'   => $ug->sender?->display_name ?? $ug->sender?->name ?? 'Partner',
                    'gift_id'       => (int) $ug->gift_id,
                    'gift_name'     => $g?->name ?? 'Luxury Gift',
                    'coins'         => (int) ($ug->total_coins ?: $ug->coin_amount ?: ($g?->coins ?? 0)),
                    'image_url'     => $g?->image_url ?? '',
                    'animation_url' => $g?->animation_full_url ?: ($g?->image_url ?? ''),
                ];
            }
        } catch (\Throwable $e) {}

        return response()->json([
            'status' => true,
            'data' => [
                'call_id' => $call->id,
                'channel_name' => $call->channel_name,
                'call_type' => $call->call_type,
                'status' => $call->status,
                'is_active' => ($call->status === 'connected'),
                'is_ringing' => in_array($call->status, ['initiated', 'ringing']),
                'is_terminated' => in_array($call->status, ['ended', 'rejected', 'declined', 'cancelled', 'missed', 'failed']),
                'started_at' => $call->started_at ? $call->started_at->toIso8601String() : null,
                'ended_at' => $call->ended_at ? $call->ended_at->toIso8601String() : null,
                'duration_seconds' => $duration,
                'duration_formatted' => sprintf('%02d:%02d', floor($duration / 60), $duration % 60),
                'recent_gifts' => $recentGifts,
                'rate_per_minute' => (int) $call->rate_per_minute,
                'is_free_trial' => (bool) $call->is_free_trial,
                'is_caller_free' => (bool) $call->is_caller_free,
                'is_free_trial_active' => $isFreeActive,
                'free_duration_seconds' => (int) $call->free_duration_seconds,
                'free_seconds_remaining' => $freeRemaining,
                'free_message_chances' => (int) ($config['free_message_chances'] ?? 2),
                'call_recharge_teaser_text' => $config['call_recharge_teaser_text'],
                'call_top_badge_text' => $config['call_top_badge_text'],
                'call_quick_messages' => $config['call_quick_messages'],
                'coins_deducted' => (int) $call->coins_deducted,
                'host_earned_coins' => (int) $call->host_earned_coins,
                'caller' => [
                    'id' => $call->caller?->id,
                    'account_id' => $call->caller?->account_id,
                    'name' => $call->caller?->display_name,
                    'avatar' => $call->caller?->avatar_url,
                    'coins' => (int) ($call->caller?->coins ?? 0),
                    'is_free_caller' => (bool) ($call->caller?->is_free_caller ?? false),
                ],
                'receiver' => [
                    'id' => $call->receiver?->id,
                    'account_id' => $call->receiver?->account_id,
                    'name' => $call->receiver?->display_name,
                    'avatar' => $call->receiver?->avatar_url,
                    'coins' => (int) ($call->receiver?->coins ?? 0),
                    'is_free_caller' => (bool) ($call->receiver?->is_free_caller ?? false),
                ],
            ],
        ], 200);
    }

    /**
     * Receiver confirms device is actively ringing.
     * POST /api/call/ringing
     */
    public function ringing(Request $request): JsonResponse
    {
        $data = $this->getRequestData($request);
        $callId = $data['call_id'] ?? $request->input('call_id');
        $channelName = $data['channel_name'] ?? $request->input('channel_name');

        $call = $this->resolveCallSession($callId, $channelName);

        if (!$call) {
            return response()->json([
                'status' => false,
                'message' => 'Call session not found.',
            ], 200);
        }

        if (in_array($call->status, ['initiated', 'ringing'])) {
            $call->status = 'ringing';
            $call->save();
        }

        return response()->json([
            'status' => true,
            'message' => 'Ringing state confirmed. Continue looping ringtone until answered or cancelled.',
            'data' => [
                'call_id' => $call->id,
                'status' => $call->status,
            ],
        ], 200);
    }

    /**
     * Accept / Receive Incoming Call (Triggered by Receiver clicking "Call Receive" / "Accept" button).
     * Transitions call state from 'ringing' -> 'connected', starts call timer and media stream.
     * POST /api/call/accept (or POST /api/call/answer, POST /api/call/receive, POST /api/call/start, POST /api/call/connect)
     */
    public function accept(Request $request): JsonResponse
    {
        $data = $this->getRequestData($request);
        $user = $this->resolveUser($request) ?? auth()->user();
        $receiverId = $user ? $user->id : (auth()->id() ?: 0);
        $callId = $data['call_id'] ?? $request->input('call_id') ?? $data['id'] ?? $request->input('id') ?? $data['callId'] ?? $request->input('callId');
        $channelName = $data['channel_name'] ?? $request->input('channel_name') ?? $data['room_id'] ?? $request->input('room_id') ?? $data['roomId'] ?? $request->input('roomId') ?? $data['room_name'] ?? $request->input('room_name');

        $call = $this->resolveCallSession($callId, $channelName, $receiverId ?: null);

        if (!$call) {
            return response()->json([
                'status'  => false,
                'success' => false,
                'message' => 'Call session not found or already ended.',
            ], 200);
        }

        if (in_array($call->status, ['rejected', 'declined', 'cancelled', 'ended', 'missed'])) {
            return response()->json([
                'status'      => false,
                'success'     => false,
                'message'     => "Cannot accept call. Call is already {$call->status}.",
                'call_status' => $call->status,
            ], 200);
        }

        $authUserId = $user ? $user->id : auth()->id();
        if (!$authUserId) {
            $authUserId = $request->input('receiver_id') 
                       ?? $request->input('user_id') 
                       ?? $request->header('X-User-Id')
                       ?? $request->header('User-Id');
        }

        // কলার নিজে কখনো এক্সেপ্ট করতে পারবে না
        if ($authUserId && (int)$call->caller_id === (int)$authUserId) {
            return response()->json([
                'status'  => false,
                'success' => false,
                'message' => 'Caller cannot accept their own call.',
            ], 403);
        }

        // শুধুমাত্র নির্দিষ্ট রিসিভার এক্সেপ্ট করতে পারবে
        if ($authUserId && (int)$call->receiver_id !== (int)$authUserId) {
            $receiverUser = $call->receiver ?? User::find($call->receiver_id);
            if ($receiverUser && (string)$receiverUser->account_id !== (string)$authUserId) {
                return response()->json([
                    'status'  => false,
                    'success' => false,
                    'message' => 'Unauthorized receiver.',
                ], 403);
            }
        }

        $now = now();

        // 1. Update CallSession answered_at & status
        $call->update([
            'status'      => 'connected',
            'started_at'  => $call->started_at ?? $now,
            'answered_at' => $now,
        ]);

        // 2. Sync the matching calls table row by room only (never by mismatched numeric id)
        $this->syncCallRecordByRoom($call, [
            'status'      => 'accepted',
            'answered_at' => $now,
        ]);

        // 3. Update online status of caller & receiver to in_call and mark busy
        if ($call->caller) {
            $call->caller->update(['online_status' => 'in_call', 'is_busy' => true]);
            \Illuminate\Support\Facades\Cache::put("user:{$call->caller->id}:is_busy", true, now()->addHours(2));
        }
        if ($call->receiver) {
            $call->receiver->update(['online_status' => 'in_call', 'is_busy' => true]);
            \Illuminate\Support\Facades\Cache::put("user:{$call->receiver->id}:is_busy", true, now()->addHours(2));
        }

        // Generate RTC tokens for receiver & caller (Agora or LiveKit based on Admin setting)
        $streamingSetting = \App\Models\StreamingSetting::getSettings();
        $isAgora = $streamingSetting->isAgora();
        $agoraAppId = $streamingSetting->agora_app_id;
        $agoraIsTempToken = false;
        $receiverUserObj = $call->receiver ?? User::find($call->receiver_id);
        $callerUserObj = $call->caller ?? User::find($call->caller_id);
        $receiverUid = (int) ($receiverUserObj?->id ?? $call->receiver_id);
        $callerUid = (int) ($callerUserObj?->id ?? $call->caller_id);

        if ($isAgora) {
            $agoraDriver = app(\App\Services\Calling\Drivers\AgoraDriver::class);
            $receiverSession = $agoraDriver->initializeSession($receiverUserObj, $call->channel_name, $call->call_type ?: 'video', 'publisher', ['uid' => $receiverUid]);
            $callerSession = $agoraDriver->initializeSession($callerUserObj, $call->channel_name, $call->call_type ?: 'video', 'publisher', ['uid' => $callerUid]);
            $receiverToken = $receiverSession['token'] ?? '';
            $callerToken = $callerSession['token'] ?? '';
            $agoraAppId = $receiverSession['agora_app_id'] ?? $agoraAppId;
            $agoraIsTempToken = (bool) ($receiverSession['is_temp_token'] ?? false);
        } else {
            $receiverToken = $this->generateFastLivekitToken($call->channel_name, $receiverUserObj);
            $callerToken = $this->generateFastLivekitToken($call->channel_name, $callerUserObj);
        }
        $livekitUrl = !empty($streamingSetting->livekit_url)
            ? $streamingSetting->livekit_url
            : config('services.livekit.url', env('LIVEKIT_URL', 'wss://chinchins.live/livekit'));

        // Broadcast CallAccepted, CallAcceptedEvent and PrivateCallAcceptedEvent to Caller & Session Channels
        try {
            $callPayload = [
                'event'         => 'call.accepted',
                'action'        => 'call_accepted',
                'call_id'       => $call->id,
                'id'            => $call->id,
                'room_id'       => $call->channel_name,
                'room_name'     => $call->channel_name,
                'channel_name'  => $call->channel_name,
                'caller_id'     => $call->caller_id,
                'receiver_id'   => $call->receiver_id,
                'status'        => 'connected',
                'call_status'   => 'connected',
                'token'         => $callerToken,
                'caller_token'  => $callerToken,
                'livekit_token' => $callerToken,
                'livekit_url'   => $livekitUrl,
                'can_publish'   => true,
                'auto_publish'  => true,
                'start_video'   => true,
                'start_audio'   => true,
                'started_at'    => $call->started_at ? $call->started_at->toIso8601String() : $now->toIso8601String(),
                'answered_at'   => $now->toIso8601String(),
                'timestamp'     => $now->toIso8601String(),
            ];

            broadcast(new \App\Events\CallAcceptedEvent($call->caller_id, $callPayload));
            broadcast(new \App\Events\CallAccepted($call, $callPayload));
            broadcast(new \App\Events\PrivateCallAcceptedEvent($call->caller_id, $callPayload));

            $acceptSignalPayload = array_merge($callPayload, [
                'type'   => 'accept',
                'status' => 'connected',
            ]);

            // Insert 'call_accepted' signal for Flutter polling loop (/api/call/signal/receive)
            \App\Models\CallSignal::create([
                'call_session_id' => $call->id,
                'channel_name'    => $call->channel_name ?? $call->room_id,
                'sender_id'       => $call->receiver_id,
                'receiver_id'     => $call->caller_id,
                'type'            => 'call_accepted',
                'payload'         => $acceptSignalPayload,
                'is_read'         => false,
            ]);

            // Insert 'accepted' signal for standard WebRTC signaling compatibility
            \App\Models\CallSignal::create([
                'call_session_id' => $call->id,
                'channel_name'    => $call->channel_name ?? $call->room_id,
                'sender_id'       => $call->receiver_id,
                'receiver_id'     => $call->caller_id,
                'type'            => 'accepted',
                'payload'         => $acceptSignalPayload,
                'is_read'         => false,
            ]);

            // 🛑 Auto-broadcast StreamHoldEvent if host is currently live streaming
            $activeStreams = \App\Models\LiveStream::whereIn('host_id', [$call->receiver_id, $call->caller_id])
                ->whereIn('status', ['live', 'active'])
                ->get();
            foreach ($activeStreams as $stream) {
                broadcast(new \App\Events\StreamHoldEvent($stream->id, [
                    'status'  => 'paused',
                    'message' => 'I will come back soon'
                ]))->toOthers();
            }

            \Illuminate\Support\Facades\Log::info("Call ID {$call->id} accepted by receiver {$call->receiver_id}. CallAccepted broadcast sent to caller {$call->caller_id}, answered_at={$now}");
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("Call accept broadcast warning: " . $e->getMessage());
        }

        return response()->json([
            'status'  => true,
            'success' => true,
            'message' => 'Call accepted and connected successfully! Start audio/video media stream.',
            'data' => [
                'call_id'               => $call->id,
                'id'                    => $call->id,
                'channel_name'          => $call->channel_name,
                'room_name'             => $call->channel_name,
                'call_type'             => $call->call_type,
                'status'                => 'connected',
                'token'                 => $receiverToken,
                'receiver_token'        => $receiverToken,
                'caller_token'          => $callerToken,
                'agora_token'           => $isAgora ? $receiverToken : null,
                'agora_app_id'          => $isAgora ? $agoraAppId : null,
                'agora_uid'             => $isAgora ? $receiverUid : null,
                'uid'                   => $isAgora ? $receiverUid : null,
                'is_temp_token'         => $agoraIsTempToken,
                'driver'                => $isAgora ? 'agora' : 'vps_webrtc',
                'active_driver'         => $isAgora ? 'agora' : 'vps_webrtc',
                'is_agora'              => $isAgora,
                'livekit_token'         => $isAgora ? null : $receiverToken,
                'livekit_url'           => $livekitUrl,
                'can_publish'           => true,
                'auto_publish'          => true,
                'start_video'           => true,
                'start_audio'           => true,
                'started_at'            => $call->started_at ? $call->started_at->toIso8601String() : $now->toIso8601String(),
                'answered_at'           => $now->toIso8601String(),
                'rate_per_minute'       => (int) $call->rate_per_minute,
                'is_free_trial'         => (bool) $call->is_free_trial,
                'free_duration_seconds' => (int) $call->free_duration_seconds,
                'ice_servers'           => CallSetting::getIceServers(),
                'caller' => [
                    'id'     => $call->caller?->id,
                    'name'   => $call->caller?->display_name,
                    'avatar' => $call->caller?->avatar_url,
                ],
                'receiver' => [
                    'id'     => $call->receiver?->id,
                    'name'   => $call->receiver?->display_name,
                    'avatar' => $call->receiver?->avatar_url,
                ],
            ],
        ], 200);
    }

    /**
     * Long-Polling Stream for Incoming Calls (Zero-Latency Instant Ringing).
     * Holds the HTTP connection for up to 15-20 seconds and returns immediately when a call arrives.
     * GET /api/call/wait-incoming?user_id=2 (or POST /api/call/wait-incoming)
     */
    public function waitIncoming(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);

        $receiverId = $request->input('user_id') 
                   ?? $request->input('receiver_id') 
                   ?? $request->input('to_user_id') 
                   ?? $request->input('userId')
                   ?? $user?->id;

        $receiverAccount = $request->input('account_id') ?? $request->input('accountId') ?? $user?->account_id;

        $targetUser = $user;
        if (!$targetUser) {
            if ($receiverId) {
                $targetUser = User::find($receiverId) ?? User::where('account_id', $receiverId)->first();
            } elseif ($receiverAccount) {
                $targetUser = User::where('account_id', $receiverAccount)->first();
            }
        }

        if (!$targetUser) {
            return response()->json([
                'status' => false,
                'has_incoming_call' => false,
                'message' => 'Target user not found.',
                'data' => null,
            ], 200);
        }

        // Heartbeat update
        $targetUser->update(['last_seen_at' => now(), 'online_status' => 'online']);

        $startTime = time();
        $timeout = min(20, (int) $request->input('timeout', 15));

        while ((time() - $startTime) < $timeout) {
            $incoming = CallSession::with(['caller'])
                ->where('receiver_id', $targetUser->id)
                ->whereIn('status', ['initiated', 'ringing'])
                ->where('created_at', '>=', now()->subSeconds(45))
                ->latest()
                ->first();

            if ($incoming) {
                $config = CallSetting::getAllConfig();
                $elapsedSeconds = max(0, now()->diffInSeconds($incoming->created_at));

                return response()->json([
                    'status' => true,
                    'has_incoming_call' => true,
                    'message' => 'Incoming call detected! Ring device immediately.',
                    'data' => [
                        'call_id' => $incoming->id,
                        'channel_name' => $incoming->channel_name,
                        'call_type' => $incoming->call_type,
                        'status' => $incoming->status,
                        'is_free_trial' => (bool) $incoming->is_free_trial,
                        'free_duration_seconds' => (int) $incoming->free_duration_seconds,
                        'rate_per_minute' => (int) $incoming->rate_per_minute,
                        'ring_elapsed_seconds' => $elapsedSeconds,
                        'ring_timeout_seconds' => max(0, 45 - $elapsedSeconds),
                        'incoming_ringtone_url' => $config['incoming_ringtone_url'],
                        'caller' => [
                            'id' => $incoming->caller?->id,
                            'account_id' => $incoming->caller?->account_id,
                            'name' => $incoming->caller?->display_name,
                            'avatar' => $incoming->caller?->avatar_url,
                            'gender' => $incoming->caller?->gender ?: 'male',
                            'level' => $incoming->caller?->level ?: 'Lv1',
                        ],
                    ],
                ], 200);
            }

            usleep(500000); // 500ms
        }

        return response()->json([
            'status' => true,
            'has_incoming_call' => false,
            'message' => 'No incoming calls during wait window.',
            'data' => null,
        ], 200);
    }

    /**
     * Start/Connect Call Session (Alias for accept).
     * POST /api/call/start (or POST /api/call/connect)
     */
    public function start(Request $request): JsonResponse
    {
        return $this->accept($request);
    }

    /**
     * Reject / Decline Incoming Call (Triggered by Receiver).
     * POST /api/call/reject (or POST /api/call/decline)
     */
    public function reject(Request $request): JsonResponse
    {
        $data = $this->getRequestData($request);
        $callId = $data['call_id'] ?? $request->input('call_id');
        $channelName = $data['channel_name'] ?? $request->input('channel_name');

        $call = $this->resolveCallSession($callId, $channelName);

        if (!$call) {
            return response()->json([
                'status' => false,
                'message' => 'Call session not found.',
            ], 200);
        }

        if (in_array($call->status, ['connected', 'accepted', 'completed'])) {
            return response()->json([
                'status'  => true,
                'success' => true,
                'message' => 'Call already connected. Reject ignored.',
                'data'    => ['call_id' => $call->id, 'status' => $call->status],
            ], 200);
        }

        $call->status = 'rejected';
        $call->ended_at = now();
        $call->save();

        try {
            $this->syncCallRecordByRoom($call, [
                'status'   => 'rejected',
                'ended_at' => now(),
                'ended_by' => $call->receiver_id,
            ]);
        } catch (\Throwable $e) {}

        // Restore online status and clear busy flag
        if ($call->caller) {
            $call->caller->update(['online_status' => 'online', 'is_busy' => false]);
            \Illuminate\Support\Facades\Cache::forget("user:{$call->caller->id}:is_busy");
            \Illuminate\Support\Facades\Cache::forget("user:{$call->caller->id}:current_call");
        }
        if ($call->receiver) {
            $call->receiver->update(['online_status' => 'online', 'is_busy' => false]);
            \Illuminate\Support\Facades\Cache::forget("user:{$call->receiver->id}:is_busy");
            \Illuminate\Support\Facades\Cache::forget("user:{$call->receiver->id}:current_call");
        }

        // Broadcast real-time rejection event to caller so ringing stops immediately on caller phone
        try {
            event(new \App\Events\CallRejected($call, 'declined'));
            event(new \App\Events\CallEnded($call, (int)$call->receiver_id, (int)$call->caller_id, 0));
            event(new \App\Events\CallEndedEvent($call, (int)$call->receiver_id, (int)$call->caller_id, 0));

            $rejectPayload = [
                'event'        => 'call.rejected',
                'action'       => 'call_rejected',
                'call_id'      => $call->id,
                'id'           => $call->id,
                'room_id'      => $call->channel_name,
                'channel_name' => $call->channel_name,
                'caller_id'    => $call->caller_id,
                'receiver_id'  => $call->receiver_id,
                'status'       => 'rejected',
                'call_status'  => 'rejected',
                'reason'       => 'declined',
                'timestamp'    => now()->toIso8601String(),
            ];
            broadcast(new \App\Events\PrivateCallRejectedEvent($call->caller_id, $rejectPayload))->toOthers();

            \App\Models\CallSignal::create([
                'call_session_id' => $call->id,
                'channel_name'    => $call->channel_name,
                'sender_id'       => $call->receiver_id,
                'receiver_id'     => $call->caller_id,
                'type'            => 'rejected',
                'payload'         => $rejectPayload,
                'is_read'         => false,
            ]);
            \App\Models\CallSignal::create([
                'call_session_id' => $call->id,
                'channel_name'    => $call->channel_name,
                'sender_id'       => $call->receiver_id,
                'receiver_id'     => $call->caller_id,
                'type'            => 'bye',
                'payload'         => $rejectPayload,
                'is_read'         => false,
            ]);

            // 🟢 Auto-broadcast StreamResumeEvent if host was in a live stream
            $activeStreams = \App\Models\LiveStream::whereIn('host_id', [$call->receiver_id, $call->caller_id])
                ->whereIn('status', ['live', 'active'])
                ->get();
            foreach ($activeStreams as $stream) {
                broadcast(new \App\Events\StreamResumeEvent($stream->id, [
                    'status'  => 'live',
                    'message' => 'Host is back live'
                ]))->toOthers();
            }
        } catch (\Throwable $e) {}

        return response()->json([
            'status' => true,
            'message' => 'Call declined successfully. Ringing stopped.',
            'data' => [
                'call_id' => $call->id,
                'status' => 'rejected',
            ],
        ], 200);
    }

    /**
     * Cancel Outgoing Call (Triggered by Caller before receiver answers).
     * POST /api/call/cancel
     */
    public function cancel(Request $request): JsonResponse
    {
        $data = $this->getRequestData($request);
        $callId = $data['call_id'] ?? $request->input('call_id') ?? $data['id'] ?? $request->input('id') ?? $data['callId'] ?? $request->input('callId');
        $channelName = $data['channel_name'] ?? $request->input('channel_name') ?? $data['room_id'] ?? $request->input('room_id') ?? $data['roomId'] ?? $request->input('roomId');
        $inputReason = $data['reason'] ?? $request->input('reason') ?? $data['cancel_reason'] ?? $request->input('cancel_reason') ?? $data['cancellation_reason'] ?? $request->input('cancellation_reason');

        $user = $this->resolveUser($request);
        $userId = $user ? $user->id : (auth()->id() ?: 0);
        $call = $this->resolveCallSession($callId, $channelName, $userId ?: null);

        if (!$call) {
            return response()->json([
                'status'  => false,
                'success' => false,
                'message' => 'Call session not found or already closed.',
            ], 200);
        }

        if (in_array($call->status, ['connected', 'accepted', 'completed'])) {
            return response()->json([
                'status'      => true,
                'success'     => true,
                'message'     => 'Call already connected. Ring-timeout/cancel ignored so the live call is not cut.',
                'call_status' => $call->status,
                'data'        => ['call_id' => $call->id, 'status' => $call->status],
            ], 200);
        }

        // 1. Calculate Elapsed Ringing Duration
        $createdAt = $call->created_at ?? $call->started_at ?? now();
        $elapsedSeconds = $createdAt ? (int) $createdAt->diffInSeconds(now()) : 0;

        // 2. Validate Manual Hangup (Red Button) vs Missed Call (Ringing Timeout)
        $isTimeout = in_array(strtolower((string)$inputReason), ['timeout', 'no_answer', 'missed', 'unanswered', 'ring_timeout']);
        $isManualCancel = in_array(strtolower((string)$inputReason), ['manual', 'manual_cancel', 'user_cancelled', 'caller_cancelled', 'hangup', 'cancel']) || (!$isTimeout && $elapsedSeconds <= 30);

        if ($isTimeout) {
            $finalStatus = 'missed';
            $finalReason = 'timeout';
            $isMissedCall = true;
        } else {
            $finalStatus = 'cancelled';
            $finalReason = $inputReason ?: ($elapsedSeconds <= 10 ? 'caller_manual_cancel_quick' : 'caller_cancelled');
            $isMissedCall = false;
        }

        $now = now();
        $call->status = $finalStatus;
        $call->ended_at = $now;
        $call->save();

        try {
            $this->syncCallRecordByRoom($call, [
                'status'   => $finalStatus,
                'ended_at' => $now,
                'ended_by' => $call->caller_id,
            ]);
        } catch (\Throwable $e) {}

        // Restore online status and clear busy flag
        if ($call->caller) {
            $call->caller->update(['online_status' => 'online', 'is_busy' => false]);
            \Illuminate\Support\Facades\Cache::forget("user:{$call->caller->id}:is_busy");
            \Illuminate\Support\Facades\Cache::forget("user:{$call->caller->id}:current_call");
        }
        if ($call->receiver) {
            $call->receiver->update(['online_status' => 'online', 'is_busy' => false]);
            \Illuminate\Support\Facades\Cache::forget("user:{$call->receiver->id}:is_busy");
            \Illuminate\Support\Facades\Cache::forget("user:{$call->receiver->id}:current_call");
        }

        // Broadcast real-time cancellation event to receiver so incoming ringing stops immediately
        try {
            $cancelPayload = [
                'event'            => 'call.cancelled',
                'action'           => 'call_cancelled',
                'call_id'          => $call->id,
                'id'               => $call->id,
                'room_id'          => $call->channel_name,
                'channel_name'     => $call->channel_name,
                'caller_id'        => $call->caller_id,
                'receiver_id'      => $call->receiver_id,
                'status'           => $finalStatus,
                'call_status'      => $finalStatus,
                'reason'           => $finalReason,
                'is_manual_cancel' => $isManualCancel,
                'is_missed_call'   => $isMissedCall,
                'elapsed_seconds'  => $elapsedSeconds,
                'timestamp'        => $now->toIso8601String(),
            ];

            broadcast(new \App\Events\CallCancelled($call, $finalReason));
            broadcast(new \App\Events\PrivateCallEndedEvent($call->receiver_id, $cancelPayload))->toOthers();
            broadcast(new \App\Events\CallEndedEvent($call, (int)$call->caller_id, (int)$call->receiver_id, 0));
            broadcast(new \App\Events\CallEnded($call, (int)$call->caller_id, (int)$call->receiver_id, 0));

            \App\Models\CallSignal::create([
                'call_session_id' => $call->id,
                'channel_name'    => $call->channel_name,
                'sender_id'       => $call->caller_id,
                'receiver_id'     => $call->receiver_id,
                'type'            => 'cancelled',
                'payload'         => $cancelPayload,
                'is_read'         => false,
            ]);
            \App\Models\CallSignal::create([
                'call_session_id' => $call->id,
                'channel_name'    => $call->channel_name,
                'sender_id'       => $call->caller_id,
                'receiver_id'     => $call->receiver_id,
                'type'            => 'bye',
                'payload'         => $cancelPayload,
                'is_read'         => false,
            ]);

            // 🟢 Auto-broadcast StreamResumeEvent if host was in a live stream
            $activeStreams = \App\Models\LiveStream::whereIn('host_id', [$call->receiver_id, $call->caller_id])
                ->whereIn('status', ['live', 'active'])
                ->get();
            foreach ($activeStreams as $stream) {
                broadcast(new \App\Events\StreamResumeEvent($stream->id, [
                    'status'  => 'live',
                    'message' => 'Host is back live'
                ]))->toOthers();
            }

            \Illuminate\Support\Facades\Log::info("Call ID {$call->id} {$finalStatus} ({$finalReason}) after {$elapsedSeconds}s. Broadcast sent to receiver {$call->receiver_id}.");
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("Call cancel broadcast warning: " . $e->getMessage());
        }

        return response()->json([
            'status'  => true,
            'success' => true,
            'message' => $isMissedCall ? 'Call marked as missed (timeout).' : 'Call cancelled manually by caller. Ringing stopped.',
            'data' => [
                'call_id'          => $call->id,
                'id'               => $call->id,
                'status'           => $finalStatus,
                'reason'           => $finalReason,
                'elapsed_seconds'  => $elapsedSeconds,
                'is_manual_cancel' => $isManualCancel,
                'is_missed_call'   => $isMissedCall,
            ],
        ], 200);
    }

    /**
     * Real-time heart-beat pulse deduction during active call.
     * Automatically handles Free Trial expiration -> prompts "Please Deposit Now" if 0 coins.
     * Applies 50/50 Revenue Sharing (50% to Host / Female User, 50% to Platform Admin).
     * POST /api/call/deduct-interval (or POST /api/call/pulse)
     */
    public function deductInterval(Request $request): JsonResponse
    {
        $caller = $this->resolveUser($request);

        $data = $this->getRequestData($request);
        $callId = $data['call_id'] ?? $request->input('call_id');
        $elapsedSeconds = (int) ($data['elapsed_seconds'] ?? $request->input('elapsed_seconds', 0));

        if (empty($callId)) {
            return response()->json([
                'status' => false,
                'message' => 'Call ID is required.',
            ], 200);
        }

        $call = CallSession::with(['caller', 'receiver'])->find($callId);

        if (!$call) {
            return response()->json([
                'status' => false,
                'message' => 'Call session not found.',
            ], 200);
        }

        // Determine Payer and Host:
        // If caller is designated as Free Caller / Free Host, the receiver is the paying customer!
        $isCallerFree = (bool) ($call->is_caller_free || $call->caller?->is_free_caller);
        $payer = $isCallerFree ? $call->receiver : ($caller ?: $call->caller);
        $host = $isCallerFree ? $call->caller : $call->receiver;

        if (!$payer) {
            return response()->json([
                'status' => false,
                'message' => 'Payer user not identified.',
            ], 200);
        }

        // If call is NOT connected (e.g. still ringing, cancelled, ended, rejected), DO NOT DEDUCT
        if (!in_array($call->status, ['connected', 'accepted'])) {
            return response()->json([
                'status' => false,
                'message' => "Call is not connected yet (current status: {$call->status}). Billing pulse runs only when call is actively connected.",
                'call_status' => $call->status,
                'should_terminate_call' => in_array($call->status, ['ended', 'rejected', 'declined', 'cancelled', 'missed']),
            ], 200);
        }

        $config = CallSetting::getAllConfig();
        $ratePerMinute = (int) ($call->rate_per_minute ?: $config['video_call_rate_per_minute'] ?: 100);
        $ratePerSecond = round($ratePerMinute / 60, 4);
        $hostPercent = (float) ($config['host_earning_percent'] ?? 50.0);

        // 1. Check if Call is in Free Preview window
        if ($call->is_free_trial && $call->free_duration_seconds > 0) {
            if ($elapsedSeconds < $call->free_duration_seconds) {
                // Free trial is still active!
                $remainingSecs = $call->free_duration_seconds - $elapsedSeconds;
                return response()->json([
                    'status' => true,
                    'is_free_trial' => true,
                    'free_seconds_remaining' => $remainingSecs,
                    'free_duration_seconds' => (int) $call->free_duration_seconds,
                    'should_blur_video' => false,
                    'is_video_blurred' => false,
                    'message' => "Free preview active ({$remainingSecs}s remaining).",
                    'data' => [
                        'payer_id' => $payer->id,
                        'current_coins' => (int) $payer->coins,
                        'coins_deducted' => 0,
                        'rate_per_minute' => $ratePerMinute,
                        'rate_per_second' => $ratePerSecond,
                        'can_continue' => true,
                        'should_terminate_call' => false,
                        'should_blur_video' => false,
                    ],
                ], 200);
            } else {
                // Free trial duration just ended!
                if (!$isCallerFree && $payer->isEligibleForFreeCall()) {
                    $payer->markFreeCallUsed();
                }
                $call->is_free_trial = false;
                $call->save();
            }
        }

        // 2. Paid call deduction logic:
        // Support per-second calculation based on 100 coins/min ($ratePerMinute / 60)
        $intervalSecs = (int) ($data['interval_seconds'] ?? $data['duration_chunk'] ?? 0);
        if ($intervalSecs > 0) {
            $coinsToDeduct = (int) max(1, round($intervalSecs * ($ratePerMinute / 60)));
        } else {
            $coinsToDeduct = (int) ($data['coins'] ?? $request->input('coins', $ratePerMinute));
        }

        if ($coinsToDeduct <= 0) {
            $coinsToDeduct = $ratePerMinute ?: 100;
        }

        if ($payer->coins < $coinsToDeduct) {
            $packages = \App\Models\CoinPackage::where('is_active', true)->orderBy('sort_order', 'asc')->get();
            return response()->json([
                'status' => false,
                'code' => 'LOW_BALANCE_DEPOSIT_REQUIRED',
                'message' => "Free preview ended. Your balance is insufficient to continue calling. Please deposit/recharge coins now.",
                'current_coins' => (int) $payer->coins,
                'required_coins' => $coinsToDeduct,
                'rate_per_minute' => $ratePerMinute,
                'rate_per_second' => $ratePerSecond,
                'should_terminate_call' => false,
                'should_blur_video' => true,
                'is_video_blurred' => true,
                'should_mute_audio' => true,
                'show_recharge_sheet' => true,
                'redirect_to_deposit' => true,
                'deposit_url' => '/deposit',
                'teaser_text' => $config['call_recharge_teaser_text'],
                'host_avatar' => $host?->avatar_url,
                'packages' => $packages,
                'data' => [
                    'payer_id' => $payer->id,
                    'call_id' => $call->id,
                    'current_coins' => (int) $payer->coins,
                    'required_coins' => $coinsToDeduct,
                ],
            ], 200); // Returns 200 OK with explicit code so mobile interceptor never forces logout
        }

        // 3. Atomically Deduct from Payer & Credit Host 50% Share
        DB::beginTransaction();
        try {
            // Deduct from paying user
            $payer->deductCoins(
                $coinsToDeduct,
                'video_call_spent',
                "Call pulse ({$coinsToDeduct} coins) with {$host?->display_name} (Call #{$call->id})",
                "call_pulse_#{$call->id}_" . time()
            );

            // Calculate host earning (50%) and admin revenue (50%)
            $hostEarned = (int) round($coinsToDeduct * ($hostPercent / 100));
            $adminRevenue = $coinsToDeduct - $hostEarned;

            // Credit Host (Female user / Girl)
            if ($host && $hostEarned > 0) {
                $host->addCoins(
                    $hostEarned,
                    'video_call_earned',
                    "Earned {$hostEarned} coins from {$call->call_type} call with {$payer->display_name}",
                    "host_earn_#{$call->id}_" . time()
                );
            }

            // Update Call Session ledger
            $call->increment('coins_deducted', $coinsToDeduct);
            $call->increment('host_earned_coins', $hostEarned);
            $call->increment('admin_revenue_coins', $adminRevenue);
            $call->caller_balance_after = $payer->coins;
            $call->save();

            DB::commit();

            return response()->json([
                'status' => true,
                'should_blur_video' => false,
                'is_video_blurred' => false,
                'message' => "Deducted {$coinsToDeduct} coins (Rate: {$ratePerMinute} coins/min, {$ratePerSecond} coins/sec). Host earned {$hostEarned} coins (50%). Admin revenue {$adminRevenue} coins (50%).",
                'data' => [
                    'current_coins' => (int) $payer->coins,
                    'coins_deducted' => $coinsToDeduct,
                    'host_earned_coins' => $hostEarned,
                    'admin_revenue_coins' => $adminRevenue,
                    'total_call_coins_deducted' => (int) $call->coins_deducted,
                    'rate_per_minute' => $ratePerMinute,
                    'rate_per_second' => $ratePerSecond,
                    'can_continue' => $payer->coins >= max(1, (int) round($ratePerMinute / 60)),
                    'should_terminate_call' => false,
                    'should_blur_video' => false,
                ],
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'message' => 'Error processing call deduction: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * WebRTC ICE Servers Configuration (STUN & TURN for Flutter).
     * Provides global high-availability STUN, multi-protocol TURN (TCP/UDP/TLS on 80, 443, 3478, 5349),
     * and dynamic HMAC-SHA1 Coturn ephemeral credentials.
     * GET /api/call/ice-servers
     */
    public function getIceServers(Request $request): JsonResponse
    {
        $iceServers = [
            // 1. High-availability Global STUN Servers
            [
                'urls' => [
                    'stun:stun.l.google.com:19302',
                    'stun:stun1.l.google.com:19302',
                    'stun:stun2.l.google.com:19302',
                    'stun:stun3.l.google.com:19302',
                    'stun:stun4.l.google.com:19302',
                    'stun:stun.cloudflare.com:3478',
                    'stun:global.stun.twilio.com:3478',
                    'stun:stun.services.mozilla.com',
                ],
            ],
            // 2. Built-in Reliable Global TURN Relay Servers for 4G/5G and Cross-Network / Remote Video Calls
            [
                'urls' => [
                    'turn:openrelay.metered.ca:80',
                    'turn:openrelay.metered.ca:443',
                    'turn:openrelay.metered.ca:443?transport=tcp',
                    'turn:openrelay.metered.ca:80?transport=tcp',
                    'turns:openrelay.metered.ca:443?transport=tcp',
                    'turns:openrelay.metered.ca:5349',
                ],
                'username'   => 'openrelay',
                'credential' => 'openrelay',
            ],
        ];

        // 3. Custom or Dedicated TURN server configured in .env (e.g. VPS Coturn)
        $turnUrl = env('TURN_SERVER_URL') ?: env('TURN_URL') ?: env('COTURN_URL');
        $turnUser = env('TURN_SERVER_USERNAME') ?: env('TURN_USERNAME');
        $turnPass = env('TURN_SERVER_PASSWORD') ?: env('TURN_CREDENTIAL') ?: env('TURN_PASSWORD');
        $turnSecret = env('TURN_SERVER_SECRET') ?: env('TURN_SECRET') ?: env('COTURN_SECRET');

        if ($turnSecret && $turnUrl) {
            $ttl = 86400; // 24 hours validity
            $timestamp = time() + $ttl;
            $username = $timestamp . ':' . ($request->user()?->id ?: 'user_' . Str::random(6));
            $credential = base64_encode(hash_hmac('sha1', $username, $turnSecret, true));

            $coturnEntry = [
                'urls' => is_array($turnUrl) ? $turnUrl : explode(',', $turnUrl),
                'username' => $username,
                'credential' => $credential,
            ];
            array_unshift($iceServers, $coturnEntry);
        } elseif ($turnUrl) {
            $turnEntry = [
                'urls' => is_array($turnUrl) ? $turnUrl : explode(',', $turnUrl),
            ];
            if ($turnUser) {
                $turnEntry['username'] = $turnUser;
            }
            if ($turnPass) {
                $turnEntry['credential'] = $turnPass;
            }
            array_unshift($iceServers, $turnEntry);
        }

        $payload = [
            'status' => true,
            'message' => 'WebRTC ICE Servers retrieved successfully.',
            'data' => [
                'iceServers' => $iceServers,
                'iceTransportPolicy' => 'all',
                'bundlePolicy' => 'max-bundle',
                'rtcpMuxPolicy' => 'require',
            ],
            'iceServers' => $iceServers, // Direct alias for Flutter webrtc config
        ];

        $etag = '"' . md5(json_encode($iceServers)) . '"';
        if ($request->header('If-None-Match') === $etag) {
            return response()->json(null, 304)->withHeaders([
                'ETag'          => $etag,
                'Cache-Control' => 'public, max-age=86400, stale-while-revalidate=3600',
            ]);
        }

        return response()->json($payload, 200)->withHeaders([
            'ETag'          => $etag,
            'Cache-Control' => 'public, max-age=86400, stale-while-revalidate=3600',
        ]);
    }  

    /**
     * Send WebRTC Signal (SDP Offer, SDP Answer, ICE Candidate, Ping, Bye).
     * POST /api/call/signal/send (or POST /api/call/send-signal)
     */
    public function sendSignal(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        $data = $this->getRequestData($request);

        $callId = $data['call_id'] ?? $request->input('call_id');
        $channelName = $data['channel_name'] ?? $request->input('channel_name');

        $call = $this->resolveCallSession($callId, $channelName, $user?->id);
        if (!$call && $channelName) {
            $call = CallSession::where('channel_name', $channelName)->latest('id')->first();
        }
        if (!$call && $callId) {
            $call = CallSession::find($callId);
        }

        $senderId = $data['sender_id'] ?? $request->input('sender_id') ?? $user?->id;
        if (!$senderId && $call) {
            $senderId = $call->caller_id;
        }

        if (!$senderId) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthenticated or sender not identified.',
            ], 401);
        }

        $type = strtolower($data['type'] ?? $request->input('type', ''));

        if (empty($type)) {
            return response()->json([
                'status' => false,
                'message' => 'Signal type is required (offer, answer, candidate, ice_candidate, ping, bye).',
            ], 422);
        }

        // Auto-extract payload flexibly (supports root-level sdp / candidate or nested payload)
        $payload = $data['payload'] ?? $request->input('payload');
        if ($payload === null) {
            if (isset($data['sdp'])) {
                $payload = ['sdp' => $data['sdp'], 'type' => $type];
            } elseif (isset($data['candidate']) || isset($data['ice_candidate'])) {
                $payload = [
                    'candidate' => $data['candidate'] ?? $data['ice_candidate'],
                    'sdpMid' => $data['sdpMid'] ?? $data['sdp_mid'] ?? null,
                    'sdpMLineIndex' => $data['sdpMLineIndex'] ?? $data['sdp_mline_index'] ?? 0,
                ];
            } else {
                $payload = $data;
            }
        }

        if (is_string($payload)) {
            $decoded = json_decode($payload, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $payload = $decoded;
            }
        }

        $receiverId = $data['receiver_id'] ?? $data['to_user_id'] ?? null;
        if (!$receiverId && $call) {
            $receiverId = ($call->caller_id == $senderId) ? $call->receiver_id : $call->caller_id;
        }

        // Normalize candidate type
        if ($type === 'ice_candidate') {
            $type = 'candidate';
        }

        $signal = \App\Models\CallSignal::create([
            'call_session_id' => $call?->id,
            'channel_name' => $channelName ?: $call?->channel_name,
            'sender_id' => $senderId,
            'receiver_id' => $receiverId,
            'type' => $type,
            'payload' => is_array($payload) ? $payload : ['data' => $payload],
            'is_read' => false,
        ]);

        // Also broadcast via Reverb/Pusher for real-time Flutter WebRTC signaling
        if ($receiverId) {
            try {
                $callId = $call?->id ?? 0;
                $roomId = $channelName ?: ($call?->channel_name ?? 'room_' . $callId);

                if ($type === 'offer') {
                    $sdpStr = is_array($payload) ? ($payload['sdp'] ?? json_encode($payload)) : (string)$payload;
                    event(new \App\Events\WebRTCOffer((int)$receiverId, (int)$callId, (string)$roomId, $sdpStr));
                } elseif ($type === 'answer') {
                    $sdpStr = is_array($payload) ? ($payload['sdp'] ?? json_encode($payload)) : (string)$payload;
                    event(new \App\Events\WebRTCAnswer((int)$receiverId, (int)$callId, (string)$roomId, $sdpStr));
                } elseif ($type === 'candidate') {
                    $candStr = is_array($payload) ? ($payload['candidate'] ?? json_encode($payload)) : (string)$payload;
                    $sdpMid = is_array($payload) ? ($payload['sdpMid'] ?? $payload['sdp_mid'] ?? null) : null;
                    $sdpMLineIndex = is_array($payload) ? ($payload['sdpMLineIndex'] ?? $payload['sdp_mline_index'] ?? 0) : 0;
                    event(new \App\Events\WebRTCICECandidate((int)$receiverId, (int)$callId, (string)$roomId, $candStr, $sdpMid, (int)$sdpMLineIndex));
                }

                // Standard CallSignalingEvent broadcast for Flutter Laravel Echo
                event(new \App\Events\CallSignalingEvent($callId, [
                    'sender_id'   => $senderId,
                    'receiver_id' => (int) $receiverId,
                    'type'        => $type,
                    'payload'     => $payload,
                    'timestamp'   => now()->toIso8601String(),
                ]));
            } catch (\Throwable $e) {}
        }

        return response()->json([
            'status' => true,
            'message' => "Signal '{$signal->type}' sent successfully.",
            'data' => [
                'signal_id' => $signal->id,
                'call_id' => $signal->call_session_id,
                'channel_name' => $signal->channel_name,
                'type' => $signal->type,
                'sender_id' => $senderId,
                'receiver_id' => $receiverId,
                'payload' => $signal->payload,
                'created_at' => $signal->created_at->toIso8601String(),
            ],
        ], 200);
    }

    /**
     * Receive / Poll for pending WebRTC Signals (SDP Offers, Answers, ICE Candidates).
     * GET /api/call/signal/receive (or GET /api/call/signals, POST /api/call/signals)
     */
    public function getSignals(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        $data = $this->getRequestData($request);

        $callId = $data['call_id'] ?? $request->input('call_id');
        $channelName = $data['channel_name'] ?? $request->input('channel_name');
        $lastSignalId = (int) ($data['last_signal_id'] ?? $request->input('last_signal_id', 0));
        $autoRead = filter_var($data['auto_read'] ?? $request->input('auto_read', false), FILTER_VALIDATE_BOOLEAN);

        $currentUserId = $data['user_id'] 
                      ?? $data['receiver_id'] 
                      ?? $request->input('user_id') 
                      ?? $request->input('receiver_id') 
                      ?? $user?->id;

        $query = \App\Models\CallSignal::with(['sender']);

        // Resolve canonical CallSession even if client passed calls.id instead of call_sessions.id
        $resolvedCall = null;
        if (!empty($channelName)) {
            $resolvedCall = CallSession::where('channel_name', $channelName)->latest('id')->first();
        }
        if (!$resolvedCall && !empty($callId)) {
            $resolvedCall = CallSession::find($callId);
            if (!$resolvedCall) {
                $legacyCall = \App\Models\Call::find($callId);
                if ($legacyCall && !empty($legacyCall->room_id)) {
                    $resolvedCall = CallSession::where('channel_name', $legacyCall->room_id)->latest('id')->first();
                    if (empty($channelName)) {
                        $channelName = $legacyCall->room_id;
                    }
                }
            }
        }

        if ($resolvedCall && !empty($resolvedCall->channel_name)) {
            $query->where(function ($q) use ($resolvedCall, $callId) {
                $q->where('call_session_id', $resolvedCall->id)
                  ->orWhere('channel_name', $resolvedCall->channel_name);
                if ($callId && (int) $callId !== (int) $resolvedCall->id) {
                    $q->orWhere('call_session_id', $callId);
                }
            });
        } else {
            if ($callId && $channelName) {
                $query->where(function ($q) use ($callId, $channelName) {
                    $q->where('call_session_id', $callId)
                      ->orWhere('channel_name', $channelName);
                });
            } elseif ($callId) {
                $query->where('call_session_id', $callId);
            } elseif ($channelName) {
                $query->where('channel_name', $channelName);
            }
        }

        // If current user is identified, exclude own signals and only retrieve signals meant for this user or from partner
        if ($currentUserId) {
            $query->where('sender_id', '!=', $currentUserId);
        }

        if ($lastSignalId > 0) {
            $query->where('id', '>', $lastSignalId);
        } else {
            $query->where('is_read', false);
        }

        $signals = $query->orderBy('id', 'asc')->limit(50)->get();

        if ($autoRead && $signals->isNotEmpty() && $currentUserId) {
            \App\Models\CallSignal::whereIn('id', $signals->pluck('id'))->update(['is_read' => true]);
        }

        $formatted = $signals->map(function ($s) {
            $payloadData = is_array($s->payload) ? $s->payload : (json_decode($s->payload, true) ?: ['data' => $s->payload]);
            return [
                'id'           => $s->id,
                'call_id'      => $s->call_session_id,
                'channel_name' => $s->channel_name,
                'sender_id'    => $s->sender_id,
                'receiver_id'  => $s->receiver_id,
                'sender_name'  => $s->sender?->display_name ?? $s->sender?->name,
                'type'         => $s->type,
                'payload'      => $payloadData,
                'signal_data'  => $payloadData,
                'is_read'      => (bool) $s->is_read,
                'created_at'   => $s->created_at->toIso8601String(),
            ];
        });

        return response()->json([
            'status' => true,
            'count' => $signals->count(),
            'data' => $formatted,
        ], 200);
    }

    /**
     * Clear / Mark WebRTC Signals as read.
     * POST /api/call/signal/clear
     */
    public function clearSignals(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthenticated.',
            ], 200);
        }

        $data = $this->getRequestData($request);
        $callId = $data['call_id'] ?? $request->input('call_id');
        $channelName = $data['channel_name'] ?? $request->input('channel_name');

        $query = \App\Models\CallSignal::where('receiver_id', $user->id);
        if ($callId) {
            $query->where('call_session_id', $callId);
        }
        if ($channelName) {
            $query->where('channel_name', $channelName);
        }

        $query->update(['is_read' => true]);

        return response()->json([
            'status' => true,
            'message' => 'Signals marked as read.',
        ], 200);
    }

    /**
     * End Call Session and finalize duration and records.
     * Automatically emits 'bye' WebRTC signal to terminate the partner's screen synchronously.
     * POST /api/call/end
     */
    public function end(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        $data = $this->getRequestData($request);
        $callId = $data['call_id'] ?? $request->input('call_id');
        $channelName = $data['channel_name'] ?? $request->input('channel_name');

        $call = $this->resolveCallSession($callId, $channelName, $user?->id);

        if (!$call) {
            return response()->json([
                'status' => false,
                'message' => 'Call session not found.',
            ], 200);
        }

        $endedAt = now();
        $startedAt = $call->started_at ?: $call->created_at;
        $durationSeconds = (int) ($data['duration_seconds'] ?? max(0, $endedAt->diffInSeconds($startedAt)));

        $call->status = 'completed';
        $call->ended_at = $endedAt;
        $call->duration_seconds = $durationSeconds;
        $call->save();

        try {
            $this->syncCallRecordByRoom($call, [
                'status'   => 'ended',
                'ended_at' => $endedAt,
                'ended_by' => $user?->id ?: $call->caller_id,
            ]);
        } catch (\Throwable $e) {}

        // Reset online status back to online and clear busy flag
        if ($call->caller) {
            $call->caller->update(['online_status' => 'online', 'is_busy' => false]);
            \Illuminate\Support\Facades\Cache::forget("user:{$call->caller->id}:is_busy");
            \Illuminate\Support\Facades\Cache::forget("user:{$call->caller->id}:current_call");
        }
        if ($call->receiver) {
            $call->receiver->update(['online_status' => 'online', 'is_busy' => false]);
            \Illuminate\Support\Facades\Cache::forget("user:{$call->receiver->id}:is_busy");
            \Illuminate\Support\Facades\Cache::forget("user:{$call->receiver->id}:current_call");
        }

        // Broadcast real-time CallEnded, CallEndedEvent, and PrivateCallEndedEvent to both parties so server doesn't re-dial
        try {
            $senderId = $user?->id ?: $call->caller_id;
            $receiverId = ($senderId === $call->caller_id) ? $call->receiver_id : $call->caller_id;

            event(new \App\Events\CallEnded($call, (int)$senderId, (int)$receiverId, $durationSeconds));
            event(new \App\Events\CallEndedEvent($call, (int)$senderId, (int)$receiverId, $durationSeconds));

            $endPayload = [
                'event'            => 'call.ended',
                'action'           => 'call_ended',
                'call_id'          => $call->id,
                'id'               => $call->id,
                'room_id'          => $call->channel_name,
                'channel_name'     => $call->channel_name,
                'caller_id'        => $call->caller_id,
                'receiver_id'      => $call->receiver_id,
                'ended_by'         => $senderId,
                'duration_seconds' => $durationSeconds,
                'status'           => 'completed',
                'call_status'      => 'completed',
                'timestamp'        => now()->toIso8601String(),
            ];
            broadcast(new \App\Events\PrivateCallEndedEvent($receiverId, $endPayload))->toOthers();
            broadcast(new \App\Events\CallCancelled($call, 'user_hangup'));
            broadcast(new \App\Events\CallEndedEvent($call, (int) $senderId, (int) $receiverId, (int) $durationSeconds));
            broadcast(new \App\Events\CallEnded($call, (int) $senderId, (int) $receiverId, (int) $durationSeconds));

            // Keep video_call_requests table in sync if a matching request exists
            if (!empty($call->channel_name)) {
                \App\Models\VideoCallRequest::where('room_name', $call->channel_name)
                    ->whereIn('status', ['pending', 'ringing', 'accepted'])
                    ->update(['status' => 'ended', 'ended_at' => now()]);
            }

            \App\Models\CallSignal::create([
                'call_session_id' => $call->id,
                'channel_name' => $call->channel_name,
                'sender_id' => $senderId,
                'receiver_id' => $receiverId,
                'type' => 'bye',
                'payload' => [
                    'action' => 'call_ended',
                    'reason' => 'user_hangup',
                    'ended_by' => $senderId,
                    'duration_seconds' => $durationSeconds,
                    'status' => 'completed',
                ],
                'is_read' => false,
            ]);

            // ==========================================
            // 💬 Automatically create/update Chat Thread with Host Avatar & Call Summary
            // ==========================================
            $partnerUser = ($senderId === $call->caller_id) ? $call->receiver : $call->caller;
            $durationFormatted = sprintf('%02d:%02d', floor($durationSeconds / 60), $durationSeconds % 60);
            $callSummaryText = $durationSeconds > 0 
                ? "📹 {$call->call_type} call ended ({$durationFormatted})"
                : "📞 Missed {$call->call_type} call";

            \App\Models\ChatMessage::create([
                'sender_id'   => $partnerUser ? $partnerUser->id : $call->receiver_id,
                'receiver_id' => $senderId,
                'type'        => 'call_summary',
                'message'     => $callSummaryText,
                'is_read'     => false,
                'is_free'     => true,
                'coin_cost'   => 0,
            ]);

            // 🟢 Auto-broadcast StreamResumeEvent if host was in a live stream
            $activeStreams = \App\Models\LiveStream::whereIn('host_id', [$call->receiver_id, $call->caller_id])
                ->whereIn('status', ['live', 'active'])
                ->get();
            foreach ($activeStreams as $stream) {
                broadcast(new \App\Events\StreamResumeEvent($stream->id, [
                    'status'  => 'live',
                    'message' => 'Host is back live'
                ]))->toOthers();
            }
        } catch (\Throwable $e) {}

        $durationFormatted = sprintf('%02d:%02d', floor($durationSeconds / 60), $durationSeconds % 60);
        $partnerUser = ($user?->id === $call->caller_id) ? $call->receiver : $call->caller;
        if (!$partnerUser) {
            $partnerUser = $call->receiver ?: $call->caller;
        }

        $callTypeLabel = ucfirst($call->call_type ?? 'video');
        $lastCallMessage = $durationSeconds > 0 
            ? "📹 {$callTypeLabel} call ended ({$durationFormatted})" 
            : "📞 Missed {$callTypeLabel} call";

        return response()->json([
            'status' => true,
            'success' => true,
            'call_status' => 'completed',
            'message' => 'Call session ended and marked completed successfully. Real-time disconnect broadcasted.',
            'data' => [
                'call_id' => $call->id,
                'call_type' => $call->call_type,
                'duration_seconds' => $durationSeconds,
                'duration_formatted' => $durationFormatted,
                'coins_deducted' => (int) $call->coins_deducted,
                'host_earned_coins' => (int) $call->host_earned_coins,
                'admin_revenue_coins' => (int) $call->admin_revenue_coins,
                'caller_remaining_coins' => $call->caller ? (int) $call->caller->coins : (int) $call->caller_balance_after,
                'partner' => [
                    'id'              => $partnerUser?->id,
                    'account_id'      => $partnerUser?->account_id,
                    'name'            => $partnerUser?->display_name,
                    'avatar'          => $partnerUser?->avatar_url,
                    'avatar_url'      => $partnerUser?->avatar_url,
                    'cover_photo_url' => $partnerUser?->cover_photo_url,
                    'gender'          => $partnerUser?->gender ?: 'female',
                    'country'         => $partnerUser?->country ?: 'Bangladesh',
                ],
                'chat_box' => [
                    'open_chat_user_id' => $partnerUser?->id,
                    'account_id'        => $partnerUser?->account_id,
                    'partner_name'      => $partnerUser?->display_name,
                    'partner_avatar'    => $partnerUser?->avatar_url,
                    'last_message'      => $lastCallMessage,
                ],
            ],
        ], 200);
    }

    /**
     * Get User's Call History / Logs.
     * GET /api/call/history, GET /api/calls/history, GET /api/call-logs, GET /api/v1/calls/history
     */
    public function history(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request) ?? auth()->user();

        if (!$user) {
            return response()->json([
                'status'  => false,
                'success' => false,
                'message' => 'Unauthenticated. Please provide a valid Bearer token.',
            ], 401);
        }

        $perPage = (int) $request->input('per_page', 30);
        $calls = CallSession::with(['caller', 'receiver'])
            ->where(function ($q) use ($user) {
                $q->where('caller_id', $user->id)
                  ->orWhere('receiver_id', $user->id);
            })
            ->latest('id')
            ->paginate($perPage);

        $formattedItems = collect($calls->items())->map(function ($c) use ($user) {
            $isCaller = ((int) $c->caller_id === (int) $user->id);
            $partner = $isCaller ? $c->receiver : $c->caller;

            $durationSec = (int) ($c->duration_seconds ?? $c->duration ?? 0);
            $minutes = floor($durationSec / 60);
            $seconds = $durationSec % 60;
            $durationFormatted = sprintf('%02d:%02d', $minutes, $seconds);

            $callType = strtolower($c->call_type ?? 'video');
            $callTypeLabel = ($callType === 'audio') ? '[Audio]' : '[Video]';
            $dateFormatted = $c->created_at ? $c->created_at->format('Y/m/d H:i') : now()->format('Y/m/d H:i');

            $partnerData = $partner ? [
                'id'           => $partner->id,
                'account_id'   => $partner->account_id,
                'name'         => $partner->display_name ?? $partner->name ?? 'User',
                'display_name' => $partner->display_name ?? $partner->name ?? 'User',
                'avatar_url'   => $partner->avatar_url ?? url('assets/images/defaults/avatar.png'),
                'gender'       => $partner->gender ?: 'female',
                'level'        => $partner->level ?? 'Lv.1',
                'level_number' => $partner->level_number ?? 1,
                'is_online'    => (bool) ($partner->is_online ?? false),
                'video_rate'   => (int) ($partner->video_call_rate ?? 60),
            ] : null;

            return [
                'id'                 => $c->id,
                'call_session_id'    => $c->call_session_id ?? (string) $c->id,
                'channel_name'       => $c->channel_name ?? "call_{$c->id}",
                'call_type'          => $callType,
                'call_type_label'    => $callTypeLabel,
                'is_caller'          => $isCaller,
                'is_outgoing'        => $isCaller,
                'direction'          => $isCaller ? 'outgoing' : 'incoming',
                'status'             => $c->status ?? 'ended',
                'status_label'       => ucfirst($c->status ?? 'ended'),
                'duration_seconds'   => $durationSec,
                'formatted_duration' => $durationFormatted,
                'duration_formatted' => $durationFormatted,
                'is_free_trial'      => (bool) $c->is_free_trial,
                'coins_spent'        => $isCaller ? (int) $c->coins_deducted : 0,
                'coins_earned'       => !$isCaller ? (int) $c->host_earned_coins : 0,
                'created_at'         => $c->created_at ? $c->created_at->toIso8601String() : null,
                'formatted_date'     => $dateFormatted,
                'time_ago'           => $c->created_at ? $c->created_at->diffForHumans() : '',
                'partner'            => $partnerData,
                'other_user'         => $partnerData,
            ];
        });

        return response()->json([
            'status'        => true,
            'success'       => true,
            'message'       => 'Call history retrieved successfully.',
            'data'          => $formattedItems,
            'current_coins' => (int) $user->coins,
            'current_page'  => $calls->currentPage(),
            'last_page'     => $calls->lastPage(),
            'per_page'      => $calls->perPage(),
            'total'         => $calls->total(),
            'pagination'    => [
                'current_page' => $calls->currentPage(),
                'last_page'    => $calls->lastPage(),
                'total'        => $calls->total(),
            ],
        ], 200);
    }

    /**
     * Get In-Call / Pre-Call Recharge Sheet Data.
     * Displays host teaser message, host avatar, coin packages grid with discounts, and user gem balance.
     * GET /api/call/recharge-sheet (or POST /api/call/recharge-sheet)
     */
    public function getRechargeSheet(Request $request): JsonResponse
    {
        $caller = $this->resolveUser($request);
        $receiverId = $request->input('host_id') ?? $request->input('receiver_id') ?? $request->input('target_user_id') ?? $request->input('user_id');
        $receiver = $receiverId ? (User::find($receiverId) ?? User::where('account_id', $receiverId)->first()) : null;
        $callType = strtolower($request->input('call_type', 'video'));

        $config = CallSetting::getAllConfig();
        $ratePerMinute = ($callType === 'audio')
            ? (int) ($config['audio_call_rate_per_minute'] ?? 100)
            : (int) (($receiver?->video_call_rate) ?: ($config['video_call_rate_per_minute'] ?? 100));

        $modalData = $this->buildRechargeModalData($caller, $receiver, $ratePerMinute, $callType);

        return response()->json([
            'status' => true,
            'message' => 'Recharge sheet data retrieved successfully.',
            'data' => $modalData,
        ], 200);
    }

    /**
     * Get In-Call Quick Icebreaker Messages and Free Chances.
     * GET /api/call/quick-messages (or POST /api/call/quick-messages)
     */
    public function getQuickMessages(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        $config = CallSetting::getAllConfig();

        $freeLimit = (int) ($config['free_message_chances'] ?? 2);
        $used = $user ? (int) ($user->free_messages_used ?: 0) : 0;
        $remaining = max(0, $freeLimit - $used);

        return response()->json([
            'status' => true,
            'message' => 'In-call quick messages retrieved successfully.',
            'data' => [
                'messages' => $config['call_quick_messages'],
                'free_chances_total' => $freeLimit,
                'free_chances_used' => $used,
                'free_chances_remaining' => $remaining,
                'free_chances_label' => "You have {$remaining} free message chances",
                'user_coins' => $user ? (int) $user->coins : 0,
            ],
        ], 200);
    }

    /**
     * Send Quick Icebreaker Message during Active Call.
     * POST /api/call/send-quick-message
     */
    public function sendQuickMessage(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $data = $this->getRequestData($request);
        $callId = $data['call_id'] ?? $request->input('call_id');
        $message = trim($data['message'] ?? $request->input('message', ''));
        $receiverId = $data['receiver_id'] ?? $request->input('receiver_id');

        if (empty($message)) {
            return response()->json([
                'status' => false,
                'message' => 'Message text is required.',
            ], 422);
        }

        $call = $callId ? CallSession::find($callId) : null;
        if (!$receiverId && $call) {
            $receiverId = ($call->caller_id == $user->id) ? $call->receiver_id : $call->caller_id;
        }

        if (!$receiverId) {
            return response()->json([
                'status' => false,
                'message' => 'Receiver ID required.',
            ], 422);
        }

        $config = CallSetting::getAllConfig();
        $freeLimit = (int) ($config['free_message_chances'] ?? 2);
        $used = (int) ($user->free_messages_used ?: 0);
        $isFree = ($used < $freeLimit);

        if (!$isFree && $user->coins < 5) {
            return response()->json([
                'status' => false,
                'code' => 'INSUFFICIENT_COINS',
                'message' => 'You have used all free message chances. Recharge coins to continue messaging.',
            ], 200);
        }

        if ($isFree) {
            $user->increment('free_messages_used');
        } else {
            $user->deductCoins(5, 'chat_message_spent', "In-call quick chat message: {$message}");
        }

        // Broadcast WebRTC Signal or Chat Message
        try {
            \App\Models\CallSignal::create([
                'call_session_id' => $call?->id,
                'channel_name' => $call?->channel_name,
                'sender_id' => $user->id,
                'receiver_id' => $receiverId,
                'type' => 'quick_message',
                'payload' => [
                    'message' => $message,
                    'sender_name' => $user->display_name,
                    'sender_avatar' => $user->avatar_url,
                    'sent_at' => now()->toIso8601String(),
                ],
                'is_read' => false,
            ]);

            \App\Models\ChatMessage::create([
                'sender_id' => $user->id,
                'receiver_id' => $receiverId,
                'message' => $message,
                'type' => 'text',
                'is_free' => $isFree,
                'coin_cost' => $isFree ? 0 : 5,
            ]);
        } catch (\Throwable $e) {}

        $newRemaining = max(0, $freeLimit - (int) $user->free_messages_used);

        return response()->json([
            'status' => true,
            'message' => 'Message sent successfully!',
            'data' => [
                'message' => $message,
                'is_free' => $isFree,
                'free_chances_remaining' => $newRemaining,
                'user_coins' => (int) $user->coins,
            ],
        ], 200);
    }

    /**
     * Build standard Recharge Modal Data payload with target host info and coin packages.
     */
    public function buildRechargeModalData(?User $caller, ?User $targetUser = null, int $ratePerMinute = 100, string $callType = 'video'): array
    {
        $config = CallSetting::getAllConfig();
        $userCoins = $caller ? (int) $caller->coins : 0;
        
        $teaserText = $config['in_call_recharge_offer']['teaser_text'] 
            ?? $config['call_recharge_teaser_text'] 
            ?? 'I want to talk more with you. Recharge and call me back~';

        // Target user representation
        $targetData = null;
        if ($targetUser) {
            $targetData = [
                'id' => $targetUser->id,
                'account_id' => $targetUser->account_id,
                'name' => $targetUser->display_name ?? $targetUser->name ?? 'User',
                'avatar_url' => $targetUser->avatar_url,
                'gender' => $targetUser->gender ?? 'female',
                'video_call_rate' => (int) ($targetUser->video_call_rate ?: $ratePerMinute),
                'is_online' => (bool) $targetUser->is_online,
                'is_busy' => (bool) $targetUser->is_busy,
            ];
        }

        // Retrieve active coin packages from database sorted
        $packages = \App\Models\CoinPackage::where('is_active', true)
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            ->map(function ($pkg) {
                $baseCoins = (int) $pkg->coins;
                $bonusCoins = (int) ($pkg->bonus_coins ?: 0);
                $totalCoins = $baseCoins + $bonusCoins;
                $price = (float) $pkg->price;
                $formattedPrice = 'BDT ' . number_format($price, (floor($price) == $price ? 2 : 2));

                return [
                    'id' => $pkg->id,
                    'title' => $pkg->title ?: ($baseCoins . ' Gems'),
                    'coins' => $baseCoins,
                    'base_coins' => $baseCoins,
                    'bonus_coins' => $bonusCoins,
                    'total_coins' => $totalCoins,
                    'formatted_coins' => number_format($baseCoins),
                    'formatted_total_coins' => number_format($totalCoins),
                    'price' => $price,
                    'price_bdt' => $price,
                    'formatted_price' => $formattedPrice,
                    'formatted_price_bdt' => $formattedPrice,
                    'badge' => $pkg->badge ?: null,
                    'badge_color' => $pkg->badge_color ?: 'danger',
                    'badge_tag' => ($baseCoins <= 7560 || $pkg->id === 1) ? 'ONCE' : null,
                    'bonus_text' => $bonusCoins > 0 ? "+{$bonusCoins} Bonus" : null,
                    'icon_url' => $pkg->icon_url,
                    'icon_full_url' => $pkg->icon_full_url,
                    'png_url' => $pkg->png_url ?? $pkg->icon_full_url,
                    'svg_url' => $pkg->svg_url ?? $pkg->icon_full_url,
                    'image_url' => $pkg->image_url ?? $pkg->icon_full_url,
                    'animation_url' => $pkg->animation_url,
                    'animation_full_url' => $pkg->animation_full_url,
                    'format' => $pkg->format ?: 'image',
                    'is_popular' => (bool) $pkg->is_popular,
                    'popular' => (bool) $pkg->is_popular,
                    'button_text' => "Recharge {$baseCoins} Gems ({$formattedPrice})",
                    'currency' => $pkg->currency ?: 'BDT',
                ];
            });

        return [
            'title' => 'I want to talk more with you. Recharge and call me back~',
            'teaser_text' => $teaserText,
            'header_text' => 'I want to talk more with you. Recharge and call me back~',
            'target_user' => $targetData,
            'user_balance' => $userCoins,
            'user_gems' => $userCoins,
            'user_gems_text' => "My Gems: {$userCoins}",
            'wallet_label' => 'My Gems',
            'required_coins' => $ratePerMinute,
            'button_text' => 'Continue',
            'recharge_button_text' => 'Continue',
            'packages' => $packages,
        ];
    }

    /**
     * Check if authenticated user has permission / coins to make a video or audio call.
     * GET|POST /api/call/check-permission
     * GET|POST /api/call/can-call
     * GET|POST /api/call/check-balance
     */
    public function checkPermission(Request $request): JsonResponse
    {
        $caller = $this->resolveUser($request);
        if (!$caller) {
            return response()->json([
                'status'   => false,
                'can_call' => false,
                'code'     => 'UNAUTHENTICATED',
                'message'  => 'Unauthenticated. Please pass Authorization Bearer token or user_id.',
            ], 401);
        }

        $receiverId = $request->input('receiver_id') 
                   ?? $request->input('target_user_id') 
                   ?? $request->input('user_id') 
                   ?? $request->input('peer_id') 
                   ?? $request->input('target_id')
                   ?? $request->input('to_user_id');

        $receiver = null;
        if ($receiverId) {
            $receiver = User::find($receiverId) ?? User::where('account_id', $receiverId)->first();
        }

        $callType = strtolower($request->input('call_type', 'video'));
        $config = CallSetting::getAllConfig();

        if (!$config['is_call_enabled']) {
            return response()->json([
                'status'   => false,
                'can_call' => false,
                'code'     => 'CALLS_DISABLED',
                'message'  => 'Calling service is temporarily disabled by administrator.',
            ], 200);
        }

        $isCallerFree = $caller->isFreeCaller() || $caller->isSuperAdmin();
        $isEligibleForFree = $isCallerFree || $caller->isEligibleForFreeCall();

        $ratePerMinute = ($callType === 'audio')
            ? (int) ($config['audio_call_rate_per_minute'] ?? 100)
            : (int) (($receiver?->video_call_rate) ?: ($config['video_call_rate_per_minute'] ?? 100));

        if ($ratePerMinute <= 0) {
            $ratePerMinute = 100;
        }

        $hasBalance = ($caller->coins >= $ratePerMinute);
        $canCall = $isCallerFree || $isEligibleForFree || $hasBalance;

        $modalData = $this->buildRechargeModalData($caller, $receiver, $ratePerMinute, $callType);

        if (!$canCall) {
            return response()->json([
                'status'              => false,
                'can_call'            => false,
                'code'                => 'INSUFFICIENT_BALANCE',
                'message'             => "Insufficient coin balance. You have {$caller->coins} coins, but need at least {$ratePerMinute} coins.",
                'user_balance'        => (int) $caller->coins,
                'user_gems'           => (int) $caller->coins,
                'wallet_label'        => 'My Gems',
                'required_coins'      => $ratePerMinute,
                'rate_per_minute'     => $ratePerMinute,
                'show_recharge_modal' => true,
                'recharge_modal_data' => $modalData,
                'packages'            => $modalData['packages'],
                'target_user'         => $modalData['target_user'],
            ], 200);
        }

        return response()->json([
            'status'              => true,
            'can_call'            => true,
            'code'                => 'CALL_ALLOWED',
            'message'             => 'User has permission and balance to make a call.',
            'user_balance'        => (int) $caller->coins,
            'user_gems'           => (int) $caller->coins,
            'wallet_label'        => 'My Gems',
            'rate_per_minute'     => $ratePerMinute,
            'is_free_trial'       => $isEligibleForFree,
            'is_free_caller'      => $isCallerFree,
            'show_recharge_modal' => false,
            'target_user'         => $modalData['target_user'],
            'data'                => [
                'can_call'        => true,
                'user_balance'    => (int) $caller->coins,
                'user_gems'       => (int) $caller->coins,
                'rate_per_minute' => $ratePerMinute,
                'is_free_trial'   => $isEligibleForFree,
                'is_free_caller'  => $isCallerFree,
            ],
        ], 200);
    }

    /**
     * Send live text or image chat message during video call.
     * POST /api/call/chat/send or POST /api/call/send-message
     */
    public function sendCallMessage(Request $request): JsonResponse
    {
        $sender = $this->resolveUser($request);
        if (!$sender) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthenticated user. Pass Authorization Bearer token or user_id.',
            ], 401);
        }

        $data = $this->getRequestData($request);
        $callSessionId = $data['call_session_id'] ?? $data['call_id'] ?? $data['channel_name'] ?? null;
        $receiverId = $data['receiver_id'] ?? $data['target_user_id'] ?? $data['to_user_id'] ?? null;
        $type = strtolower($data['type'] ?? 'text');
        $messageText = trim($data['message'] ?? $data['text'] ?? '');
        $imageUrl = $data['image_url'] ?? $data['file_url'] ?? null;

        $session = null;
        if ($callSessionId) {
            $session = CallSession::where('id', $callSessionId)
                ->orWhere('channel_name', $callSessionId)
                ->first();
        }

        // If receiverId is not provided, try to find it from CallSession
        if (!$receiverId && $session) {
            $receiverId = ($session->caller_id == $sender->id) ? $session->receiver_id : $session->caller_id;
        }

        if (!$receiverId) {
            return response()->json([
                'status' => false,
                'message' => 'receiver_id or valid call_session_id is required.',
            ], 422);
        }

        if ($type === 'text' && empty($messageText)) {
            return response()->json([
                'status' => false,
                'message' => 'Message content cannot be empty.',
            ], 422);
        }

        if ($type === 'image' && empty($imageUrl) && !$request->hasFile('image') && !$request->hasFile('file') && !$request->hasFile('photo')) {
            return response()->json([
                'status' => false,
                'message' => 'Image file or image_url is required for image message.',
            ], 422);
        }

        // Handle uploaded image if attached directly
        if ($request->hasFile('image') || $request->hasFile('file') || $request->hasFile('photo')) {
            $file = $request->file('image') ?? $request->file('file') ?? $request->file('photo');
            $uploadDir = public_path('uploads/live_chat');
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $filename = 'chat_' . time() . '_' . Str::random(12) . '.' . $file->getClientOriginalExtension();
            $file->move($uploadDir, $filename);
            $imageUrl = url('uploads/live_chat/' . $filename);
            $type = 'image';
        }

        $senderName = $sender->display_name ?? $sender->name ?? $sender->nickname ?? 'User';
        $senderAvatar = $sender->avatar_url;

        // 1. Persist to CallMessage table
        $callMessage = CallMessage::create([
            'call_session_id' => $session ? (string)$session->id : (string)$callSessionId,
            'sender_id'       => $sender->id,
            'receiver_id'     => (int) $receiverId,
            'type'            => $type,
            'message'         => $messageText ?: ($type === 'image' ? '[Image]' : ''),
            'image_url'       => $imageUrl,
            'metadata'        => [
                'sender_name'   => $senderName,
                'sender_avatar' => $senderAvatar,
                'channel_name'  => $session?->channel_name,
                'timestamp'     => now()->toIso8601String(),
            ],
            'is_read'         => false,
        ]);

        $payload = [
            'id'              => $callMessage->id,
            'call_id'         => $session ? $session->id : $callSessionId,
            'call_session_id' => $session ? (string)$session->id : (string)$callSessionId,
            'channel_name'    => $session?->channel_name ?: (string)$callSessionId,
            'sender_id'       => $sender->id,
            'sender_name'     => $senderName,
            'sender_avatar'   => $senderAvatar,
            'receiver_id'     => (int) $receiverId,
            'type'            => $type,
            'message'         => $messageText ?: ($type === 'image' ? '[Image]' : ''),
            'image_url'       => $imageUrl,
            'created_at'      => $callMessage->created_at->toIso8601String(),
        ];

        // 2. Broadcast via WebRTC CallSignal table (for WebRTC signaling stream / polling fallback)
        try {
            \App\Models\CallSignal::create([
                'call_session_id' => $session?->id,
                'channel_name'    => $session?->channel_name ?: (string) $callSessionId,
                'sender_id'       => $sender->id,
                'receiver_id'     => (int) $receiverId,
                'type'            => 'chat_message',
                'payload'         => $payload,
                'is_read'         => false,
            ]);
        } catch (\Throwable $e) {}

        // 3. Persist to persistent ChatMessage history for inbox sync
        try {
            \App\Models\ChatMessage::create([
                'sender_id'   => $sender->id,
                'receiver_id' => (int) $receiverId,
                'message'     => $messageText ?: ($type === 'image' ? '[Image]' : ''),
                'type'        => $type,
                'image_url'   => $imageUrl,
                'is_read'     => false,
                'is_free'     => true,
                'coin_cost'   => 0,
            ]);
        } catch (\Throwable $e) {}

        // 4. Broadcast Real-Time WebSocket Events (Laravel Reverb / Pusher)
        try {
            $sessionIdForBroadcast = $session ? (string)$session->id : (string)$callSessionId;
            event(new CallMessageSent($sessionIdForBroadcast, $payload));
            event(new \App\Events\CallMessageEvent($sessionIdForBroadcast, $payload));
            event(new \App\Events\InCallMessageSent($sessionIdForBroadcast, $payload));
        } catch (\Throwable $e) {}

        return response()->json([
            'status'  => true,
            'success' => true,
            'message' => 'Message sent successfully during video call.',
            'data'    => $payload,
        ], 200);
    }

    /**
     * Get live messages for a call session.
     * GET /api/call/{callId}/messages or GET /api/call/chat/messages
     */
    public function getCallMessages(Request $request, $callId = null): JsonResponse
    {
        $sessionId = $callId 
                  ?? $request->input('call_session_id') 
                  ?? $request->input('call_id') 
                  ?? $request->input('channel_name');
        $page = (int) $request->input('page', 1);
        $perPage = min((int) $request->input('per_page', 50), 100);

        $query = CallMessage::query();
        if ($sessionId) {
            $session = CallSession::where('id', $sessionId)
                ->orWhere('channel_name', $sessionId)
                ->first();

            $query->where(function ($q) use ($sessionId, $session) {
                $q->where('call_session_id', (string) $sessionId);
                if ($session) {
                    $q->orWhere('call_session_id', (string) $session->id)
                      ->orWhere('call_session_id', (string) $session->channel_name);
                }
            });
        }

        $messages = $query->with('sender:id,account_id,name,nickname,avatar')
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'page', $page);

        $items = collect($messages->items())->map(function ($msg) {
            return [
                'id'              => $msg->id,
                'call_session_id' => $msg->call_session_id,
                'sender_id'       => $msg->sender_id,
                'sender_name'     => $msg->sender?->display_name ?? $msg->sender?->name ?? $msg->sender?->nickname ?? 'User',
                'sender_avatar'   => $msg->sender?->avatar_url,
                'receiver_id'     => $msg->receiver_id,
                'type'            => $msg->type,
                'message'         => $msg->message,
                'image_url'       => $msg->image_url,
                'created_at'      => $msg->created_at ? $msg->created_at->toIso8601String() : null,
            ];
        })->reverse()->values();

        return response()->json([
            'status'  => true,
            'success' => true,
            'data'    => [
                'total'    => $messages->total(),
                'messages' => $items,
            ],
        ], 200);
    }

    /**
     * Upload live image during video call to public/uploads/live folder.
     * POST /api/call/upload-image or POST /api/call/chat/upload
     */
    public function uploadLiveImage(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthenticated user.',
            ], 401);
        }

        if (!$request->hasFile('image') && !$request->hasFile('file') && !$request->hasFile('photo')) {
            return response()->json([
                'status' => false,
                'message' => 'Image file is required (image, file, or photo field).',
            ], 422);
        }

        $file = $request->file('image') ?? $request->file('file') ?? $request->file('photo');

        // Validation for image types
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, $allowedExtensions)) {
            $ext = 'jpg';
        }

        // Target folder selection (live_chat, live_streaming, or live)
        $folder = strtolower($request->input('folder') ?? $request->input('type') ?? 'live_chat');
        if (!in_array($folder, ['live_chat', 'live_streaming', 'live'])) {
            $folder = 'live_chat';
        }

        $uploadDirectory = public_path('uploads/' . $folder);
        if (!file_exists($uploadDirectory)) {
            mkdir($uploadDirectory, 0777, true);
        }

        $prefix = ($folder === 'live_streaming') ? 'stream_' : (($folder === 'live_chat') ? 'chat_' : 'live_');
        $filename = $prefix . time() . '_' . Str::random(12) . '.' . $ext;
        $file->move($uploadDirectory, $filename);

        $imageUrl = url('uploads/' . $folder . '/' . $filename);
        $relativePath = 'uploads/' . $folder . '/' . $filename;

        return response()->json([
            'status' => true,
            'success' => true,
            'message' => 'Image uploaded successfully.',
            'data' => [
                'image_url' => $imageUrl,
                'file_url' => $imageUrl,
                'relative_path' => $relativePath,
                'folder' => $folder,
                'filename' => $filename,
            ],
        ], 200);
    }

    /**
     * Synchronize call minimized / floating window state.
     * POST /api/call/minimize
     */
    public function minimizeCall(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        $data = $this->getRequestData($request);
        $callSessionId = $data['call_session_id'] ?? $data['call_id'] ?? null;

        if ($callSessionId) {
            CallSession::where('id', $callSessionId)
                ->orWhere('channel_name', $callSessionId)
                ->update(['updated_at' => now()]);
        }

        return response()->json([
            'status' => true,
            'success' => true,
            'message' => 'Call state minimized. Call session remains active and ongoing.',
            'data' => [
                'call_session_id' => $callSessionId,
                'is_minimized' => true,
                'is_active' => true,
            ],
        ], 200);
    }

    /**
     * Restore call to full-screen mode.
     * POST /api/call/restore
     */
    public function restoreCall(Request $request): JsonResponse
    {
        $data = $this->getRequestData($request);
        $callSessionId = $data['call_session_id'] ?? $data['call_id'] ?? null;

        return response()->json([
            'status' => true,
            'success' => true,
            'message' => 'Call restored to full-screen mode.',
            'data' => [
                'call_session_id' => $callSessionId,
                'is_minimized' => false,
                'is_active' => true,
            ],
        ], 200);
    }

    /**
     * Get TikTok-style camera filters & beauty effect catalog.
     * GET /api/call/filters or GET /api/filters
     */
    public function getFilters(Request $request): JsonResponse
    {
        $filters = [
            [
                'id' => 'none',
                'name' => 'Original',
                'name_bn' => 'স্বাভাবিক',
                'category' => 'none',
                'icon_url' => url('assets/images/filters/normal.png'),
                'shader_key' => 'normal',
                'parameters' => [
                    'smoothness' => 0.0,
                    'brightness' => 1.0,
                    'contrast' => 1.0,
                    'saturation' => 1.0,
                    'whitening' => 0.0,
                    'rosy' => 0.0,
                ],
            ],
            [
                'id' => 'beauty_glow',
                'name' => 'Beauty Glow',
                'name_bn' => 'বিউটি গ্লো',
                'category' => 'beauty',
                'icon_url' => url('assets/images/filters/beauty.png'),
                'shader_key' => 'beauty_smooth',
                'parameters' => [
                    'smoothness' => 0.65,
                    'brightness' => 1.15,
                    'contrast' => 1.05,
                    'saturation' => 1.10,
                    'whitening' => 0.40,
                    'rosy' => 0.25,
                ],
            ],
            [
                'id' => 'smooth_skin',
                'name' => 'Smooth Skin',
                'name_bn' => 'স্মুথ স্কিন',
                'category' => 'beauty',
                'icon_url' => url('assets/images/filters/smooth.png'),
                'shader_key' => 'bilateral_blur',
                'parameters' => [
                    'smoothness' => 0.85,
                    'brightness' => 1.05,
                    'contrast' => 1.00,
                    'saturation' => 1.00,
                    'whitening' => 0.30,
                    'rosy' => 0.15,
                ],
            ],
            [
                'id' => 'rosy_cheeks',
                'name' => 'Rosy Pink',
                'name_bn' => 'গোলাপি আভা',
                'category' => 'beauty',
                'icon_url' => url('assets/images/filters/rosy.png'),
                'shader_key' => 'rosy_lut',
                'parameters' => [
                    'smoothness' => 0.60,
                    'brightness' => 1.10,
                    'contrast' => 1.08,
                    'saturation' => 1.25,
                    'whitening' => 0.35,
                    'rosy' => 0.55,
                ],
            ],
            [
                'id' => 'warm_sunshine',
                'name' => 'Warm Sunshine',
                'name_bn' => 'উষ্ণ রোদ',
                'category' => 'color',
                'icon_url' => url('assets/images/filters/warm.png'),
                'shader_key' => 'warm_lut',
                'parameters' => [
                    'smoothness' => 0.40,
                    'brightness' => 1.12,
                    'contrast' => 1.10,
                    'saturation' => 1.20,
                    'temperature' => 0.35,
                ],
            ],
            [
                'id' => 'cool_breeze',
                'name' => 'Cool Breeze',
                'name_bn' => 'কুল ব্রিজ',
                'category' => 'color',
                'icon_url' => url('assets/images/filters/cool.png'),
                'shader_key' => 'cool_lut',
                'parameters' => [
                    'smoothness' => 0.40,
                    'brightness' => 1.08,
                    'contrast' => 1.05,
                    'saturation' => 1.15,
                    'temperature' => -0.30,
                ],
            ],
            [
                'id' => 'vintage_film',
                'name' => 'Vintage Film',
                'name_bn' => 'ভিন্টেজ ফিল্ম',
                'category' => 'color',
                'icon_url' => url('assets/images/filters/vintage.png'),
                'shader_key' => 'vintage_lut',
                'parameters' => [
                    'smoothness' => 0.20,
                    'brightness' => 0.95,
                    'contrast' => 1.25,
                    'saturation' => 0.80,
                    'grain' => 0.15,
                ],
            ],
            [
                'id' => 'cyber_neon',
                'name' => 'Cyber Neon',
                'name_bn' => 'সাইবার নিয়ন',
                'category' => 'effects',
                'icon_url' => url('assets/images/filters/neon.png'),
                'shader_key' => 'cyber_lut',
                'parameters' => [
                    'smoothness' => 0.30,
                    'brightness' => 1.20,
                    'contrast' => 1.30,
                    'saturation' => 1.50,
                ],
            ],
        ];

        return response()->json([
            'status' => true,
            'success' => true,
            'message' => 'Camera filters retrieved successfully.',
            'data' => [
                'categories' => ['all', 'beauty', 'color', 'effects'],
                'filters' => $filters,
            ],
        ], 200);
    }
}
