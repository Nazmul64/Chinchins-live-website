<?php

namespace App\Http\Controllers\Api;

use App\Events\CallAccepted;
use App\Events\CallAcceptedEvent;
use App\Events\CallCancelled;
use App\Events\CallEnded;
use App\Events\CallIncoming;
use App\Events\CallRejected;
use App\Events\WebRTCAnswer;
use App\Events\WebRTCICECandidate;
use App\Events\WebRTCOffer;
use App\Http\Controllers\Controller;
use App\Models\Call;
use App\Models\CallSession;
use App\Models\CallSignal;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class WebRTCCallController extends Controller
{
    /**
     * Resolve authenticated user instance with token & header resilience.
     */
    protected function resolveUser(Request $request): ?User
    {
        // 1. Check Authorization Bearer token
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

        // 2. Try Sanctum guard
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

        // 3. Check custom user ID headers
        $headerUserId = $request->header('X-User-Id') 
                     ?? $request->header('User-Id') 
                     ?? $request->header('user-id') 
                     ?? $request->header('userId')
                     ?? $request->header('X-Account-Id');

        if ($headerUserId) {
            $u = User::find($headerUserId) ?? User::where('account_id', $headerUserId)->first();
            if ($u) return $u;
        }

        // 4. Check request body / query parameters
        $idParam = $request->input('user_id') 
                ?? $request->input('userId') 
                ?? $request->input('auth_user_id') 
                ?? $request->input('sender_id');

        if ($idParam) {
            $u = User::find($idParam);
            if ($u) return $u;
        }

        return null;
    }

    /**
     * Find call by ID or Room ID.
     */
    protected function findCall(mixed $idOrRoom): ?Call
    {
        if (is_numeric($idOrRoom)) {
            return Call::with(['caller', 'receiver'])->find($idOrRoom);
        }
        return Call::with(['caller', 'receiver'])->where('room_id', $idOrRoom)->first();
    }

    /**
     * 1. Create Call (Caller initiates call)
     * POST /api/calls
     */
    public function store(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $validator = Validator::make($request->all(), [
            'receiver_id' => 'required|exists:users,id',
            'call_type'   => 'nullable|in:audio,video',
            'room_id'     => 'nullable|string|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors()
            ], 422);
        }

        $receiverId = (int) $request->input('receiver_id');
        if ($user->id === $receiverId) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot call yourself'
            ], 400);
        }

        $receiver = User::find($receiverId);
        $ratePerMinute = (int) ($receiver?->call_rate_per_minute ?? $receiver?->video_call_rate ?? 100);
        $userCoins = (int) max($user->coins ?? 0, $user->wallet_balance ?? 0);
        $isFree = $user->isFreeCaller() || $user->isEligibleForFreeCall();
        if (!$isFree && $userCoins < $ratePerMinute) {
            return response()->json([
                'success'        => false,
                'status'         => false,
                'code'           => 'INSUFFICIENT_BALANCE',
                'message'        => 'Insufficient balance to start call',
                'user_balance'   => $userCoins,
                'required_coins' => $ratePerMinute,
            ], 402);
        }

        $callType = $request->input('call_type', 'video');
        $roomId = $request->input('room_id') ?: ('call_' . Str::uuid()->toString());

        // Create call record
        $call = Call::create([
            'caller_id'   => $user->id,
            'receiver_id' => $receiverId,
            'call_type'   => $callType,
            'status'      => 'calling',
            'room_id'     => $roomId,
            'started_at'  => now(),
        ]);

        // Also create CallSession
        $callSession = null;
        try {
            $callSession = CallSession::create([
                'caller_id'             => $user->id,
                'receiver_id'           => $receiverId,
                'channel_name'          => $roomId,
                'call_type'             => $callType,
                'status'                => 'ringing',
                'rate_per_minute'       => $ratePerMinute,
                'is_free_trial'         => $isFree,
                'charged_user_id'       => $user->id,
                'free_duration_seconds' => $isFree ? 16 : 0,
            ]);
        } catch (\Throwable $e) {}

        // Load caller details for event payload
        $call->load(['caller', 'receiver']);

        // Check active calling engine (Agora vs VPS WebRTC)
        $streamingSetting = \App\Models\StreamingSetting::getSettings();
        $isAgora = $streamingSetting->isAgora();
        $agoraCallerToken = null;
        $agoraReceiverToken = null;

        if ($isAgora) {
            try {
                $agoraDriver = new \App\Services\Calling\Drivers\AgoraDriver();
                $callerSession = $agoraDriver->initializeSession($user, $roomId, $callType, 'publisher', ['uid' => $user->id]);
                $receiverSession = $agoraDriver->initializeSession($receiver, $roomId, $callType, 'publisher', ['uid' => $receiverId]);
                $agoraCallerToken = $callerSession['token'] ?? null;
                $agoraReceiverToken = $receiverSession['token'] ?? null;
            } catch (\Throwable $e) {}
        }

        // 📲 Trigger Real-Time High-Priority Push Notification (wakes up receiver when backgrounded/killed)
        if ($callSession && $receiver) {
            try {
                \App\Services\PushNotificationService::sendIncomingCallPush($callSession, $user, $receiver);
            } catch (\Throwable $e) {}
        }

        // Broadcast call.incoming and IncomingCallEvent to receiver's private channel (private-user.{receiverId})
        try {
            $callData = [
                'event'        => 'call.incoming',
                'id'           => $call->id,
                'call_id'      => $call->id,
                'channel_name' => $roomId,
                'channel'      => $roomId,
                'room_name'    => $roomId,
                'call_type'    => $callType,
                'caller_id'    => $user->id,
                'engine'       => $isAgora ? 'agora' : 'vps_webrtc',
                'driver'       => $isAgora ? 'agora' : 'vps_webrtc',
                'is_agora'     => $isAgora,
                'agora_app_id' => $isAgora ? $streamingSetting->agora_app_id : null,
                'agora_token'  => $agoraReceiverToken,
                'caller'       => [
                    'id'           => $user->id,
                    'account_id'   => $user->account_id,
                    'display_name' => $user->display_name ?? $user->name,
                    'name'         => $user->display_name ?? $user->name,
                    'avatar_url'   => $user->avatar_url,
                    'level'        => $user->level ?: 'Lv1',
                    'gender'       => $user->gender ?: 'male',
                ],
                'status'       => 'calling',
                'timestamp'    => now()->toIso8601String(),
            ];
            broadcast(new CallIncoming($call, $user->id, $receiverId));
            broadcast(new \App\Events\IncomingCallEvent($receiverId, $callData))->toOthers();
            broadcast(new \App\Events\IncomingPrivateCallEvent($receiverId, $callData))->toOthers();

            \App\Models\CallSignal::create([
                'call_session_id' => $call->id,
                'channel_name'    => $roomId,
                'sender_id'       => $user->id,
                'receiver_id'     => $receiverId,
                'type'            => 'incoming_call',
                'payload'         => $callData,
                'is_read'         => false,
            ]);
        } catch (\Throwable $e) {}

        return response()->json([
            'success' => true,
            'message' => 'Call initiated successfully',
            'call'    => [
                'id'           => $call->id,
                'caller_id'    => $call->caller_id,
                'receiver_id'  => $call->receiver_id,
                'call_type'    => $call->call_type,
                'status'       => $call->status,
                'room_id'      => $call->room_id,
                'channel_name' => $call->room_id,
                'started_at'   => $call->started_at?->toIso8601String(),
                'engine'       => $isAgora ? 'agora' : 'vps_webrtc',
                'driver'       => $isAgora ? 'agora' : 'vps_webrtc',
                'is_agora'     => $isAgora,
                'agora_app_id' => $isAgora ? $streamingSetting->agora_app_id : null,
                'agora_token'  => $agoraCallerToken,
            ]
        ], 201);
    }

    /**
     * 2. Accept Call (Receiver accepts call)
     * POST /api/calls/{call}/accept
     */
    public function accept(Request $request, mixed $call): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $callInstance = $this->findCall($call);
        if (!$callInstance) {
            return response()->json(['success' => false, 'message' => 'Call not found'], 404);
        }

        if ((int)$callInstance->caller_id === (int)$user->id) {
            return response()->json([
                'status'  => false,
                'success' => false,
                'message' => 'Caller cannot accept their own call.',
            ], 403);
        }

        if ((int)$callInstance->receiver_id !== (int)$user->id) {
            return response()->json([
                'status'  => false,
                'success' => false,
                'message' => 'Unauthorized receiver.',
            ], 403);
        }

        $now = now();
        $callInstance->update([
            'status'      => 'accepted',
            'answered_at' => $now,
        ]);

        // Also sync CallSession answered_at and status
        try {
            \App\Models\CallSession::where('channel_name', $callInstance->room_id)
                ->whereIn('status', ['ringing', 'initiated', 'calling', 'connected'])
                ->update([
                    'status'      => 'connected',
                    'answered_at' => $now,
                ]);
        } catch (\Throwable $e) {}

        $callInstance->load(['caller', 'receiver']);

        // Check active calling engine for receiver token
        $streamingSetting = \App\Models\StreamingSetting::getSettings();
        $isAgora = $streamingSetting->isAgora();
        $agoraReceiverToken = null;
        if ($isAgora) {
            try {
                $agoraDriver = new \App\Services\Calling\Drivers\AgoraDriver();
                $receiverSession = $agoraDriver->initializeSession($user, $callInstance->room_id, $callInstance->call_type, 'publisher', ['uid' => $user->id]);
                $agoraReceiverToken = $receiverSession['token'] ?? null;
            } catch (\Throwable $e) {}
        }

        // Broadcast call.accepted to caller's channel and insert CallSignal for polling
        try {
            $payload = [
                'event'        => 'call.accepted',
                'type'         => 'accept',
                'action'       => 'call_accepted',
                'status'       => 'connected',
                'call_status'  => 'connected',
                'call_id'      => $callInstance->id,
                'id'           => $callInstance->id,
                'room_id'      => $callInstance->room_id,
                'channel_name' => $callInstance->room_id,
                'caller_id'    => $callInstance->caller_id,
                'receiver_id'  => $callInstance->receiver_id,
                'started_at'   => $callInstance->started_at ? $callInstance->started_at->toIso8601String() : $now->toIso8601String(),
                'answered_at'  => $now->toIso8601String(),
                'timestamp'    => $now->toIso8601String(),
            ];

            broadcast(new CallAcceptedEvent($callInstance->caller_id, $payload));
            broadcast(new CallAccepted($callInstance, $payload));
            broadcast(new \App\Events\PrivateCallAcceptedEvent($callInstance->caller_id, $payload));

            CallSignal::create([
                'call_session_id' => $callInstance->id,
                'channel_name'    => $callInstance->room_id,
                'sender_id'       => $callInstance->receiver_id,
                'receiver_id'     => $callInstance->caller_id,
                'type'            => 'call_accepted',
                'payload'         => $payload,
                'is_read'         => false,
            ]);

            CallSignal::create([
                'call_session_id' => $callInstance->id,
                'channel_name'    => $callInstance->room_id,
                'sender_id'       => $callInstance->receiver_id,
                'receiver_id'     => $callInstance->caller_id,
                'type'            => 'accepted',
                'payload'         => $payload,
                'is_read'         => false,
            ]);

            // 🛑 Auto-broadcast StreamHoldEvent if host is currently live streaming
            $activeStreams = \App\Models\LiveStream::whereIn('host_id', [$callInstance->receiver_id, $callInstance->caller_id])
                ->whereIn('status', ['live', 'active'])
                ->get();
            foreach ($activeStreams as $stream) {
                broadcast(new \App\Events\StreamHoldEvent($stream->id, [
                    'status'  => 'paused',
                    'message' => 'I will come back soon'
                ]))->toOthers();
            }
        } catch (\Throwable $e) {}

        return response()->json([
            'success'      => true,
            'call_id'      => $callInstance->id,
            'room_id'      => $callInstance->room_id,
            'channel_name' => $callInstance->room_id,
            'status'       => 'accepted',
            'engine'       => $isAgora ? 'agora' : 'vps_webrtc',
            'driver'       => $isAgora ? 'agora' : 'vps_webrtc',
            'is_agora'     => $isAgora,
            'agora_app_id' => $isAgora ? $streamingSetting->agora_app_id : null,
            'agora_token'  => $agoraReceiverToken,
        ]);
    }

    /**
     * 3. Reject Call (Receiver declines call)
     * POST /api/calls/{call}/reject
     */
    public function reject(Request $request, mixed $call): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $callInstance = $this->findCall($call);
        if (!$callInstance) {
            return response()->json(['success' => false, 'message' => 'Call not found'], 404);
        }

        $reason = $request->input('reason', 'declined');

        $callInstance->update([
            'status'   => 'rejected',
            'ended_at' => now(),
            'ended_by' => $user->id,
        ]);

        // Broadcast call.rejected to caller's channel (private-user.{caller_id})
        try {
            event(new CallRejected($callInstance, $reason));

            // 🟢 Auto-broadcast StreamResumeEvent if host was in a live stream
            $activeStreams = \App\Models\LiveStream::whereIn('host_id', [$callInstance->receiver_id, $callInstance->caller_id])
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
            'success' => true,
            'call_id' => $callInstance->id,
            'status'  => 'rejected',
        ]);
    }

    /**
     * 4. Cancel Call (Caller cancels call before receiver picks up)
     * POST /api/calls/{call}/cancel
     */
    public function cancel(Request $request, mixed $call): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $callInstance = $this->findCall($call);
        if (!$callInstance) {
            return response()->json(['success' => false, 'message' => 'Call not found'], 404);
        }

        if (in_array($callInstance->status, ['accepted', 'connected', 'ended', 'completed'], true)) {
            return response()->json([
                'success' => true,
                'status'  => $callInstance->status,
                'message' => 'Call already connected. Ring-timeout/cancel ignored so the live call is not cut.',
            ], 200);
        }

        $inputReason = $request->input('reason') ?? $request->input('cancel_reason') ?? $request->input('cancellation_reason');
        $createdAt = $callInstance->created_at ?? $callInstance->started_at ?? now();
        $elapsedSeconds = $createdAt ? (int) $createdAt->diffInSeconds(now()) : 0;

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
        $callInstance->update([
            'status'   => $finalStatus,
            'ended_at' => $now,
            'ended_by' => $user->id,
        ]);

        try {
            \App\Models\CallSession::where('channel_name', $callInstance->room_id)
                ->whereIn('status', ['ringing', 'initiated', 'calling'])
                ->update([
                    'status'   => $finalStatus,
                    'ended_at' => $now,
                ]);
        } catch (\Throwable $e) {}

        // Clear busy flags
        \Illuminate\Support\Facades\Cache::forget("user:{$callInstance->caller_id}:is_busy");
        \Illuminate\Support\Facades\Cache::forget("user:{$callInstance->receiver_id}:is_busy");

        // Broadcast cancellation / missed call events
        try {
            $cancelPayload = [
                'event'            => 'call.cancelled',
                'action'           => 'call_cancelled',
                'call_id'          => $callInstance->id,
                'id'               => $callInstance->id,
                'room_id'          => $callInstance->room_id,
                'channel_name'     => $callInstance->room_id,
                'caller_id'        => $callInstance->caller_id,
                'receiver_id'      => $callInstance->receiver_id,
                'status'           => $finalStatus,
                'call_status'      => $finalStatus,
                'reason'           => $finalReason,
                'is_manual_cancel' => $isManualCancel,
                'is_missed_call'   => $isMissedCall,
                'elapsed_seconds'  => $elapsedSeconds,
                'timestamp'        => $now->toIso8601String(),
            ];

            broadcast(new CallCancelled($callInstance, $finalReason));
            broadcast(new \App\Events\PrivateCallEndedEvent($callInstance->receiver_id, $cancelPayload))->toOthers();
            broadcast(new \App\Events\CallEndedEvent($callInstance, (int)$callInstance->caller_id, (int)$callInstance->receiver_id, 0));
            broadcast(new \App\Events\CallEnded($callInstance, (int)$callInstance->caller_id, (int)$callInstance->receiver_id, 0));

            \App\Models\CallSignal::create([
                'call_session_id' => $callInstance->id,
                'channel_name'    => $callInstance->room_id,
                'sender_id'       => $callInstance->caller_id,
                'receiver_id'     => $callInstance->receiver_id,
                'type'            => 'cancelled',
                'payload'         => $cancelPayload,
                'is_read'         => false,
            ]);

            // 🟢 Auto-broadcast StreamResumeEvent if host was in a live stream
            $activeStreams = \App\Models\LiveStream::whereIn('host_id', [$callInstance->receiver_id, $callInstance->caller_id])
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
            'success'          => true,
            'status'           => true,
            'message'          => $isMissedCall ? 'Call marked as missed (timeout).' : 'Call cancelled manually by caller.',
            'call_id'          => $callInstance->id,
            'id'               => $callInstance->id,
            'status'           => $finalStatus,
            'reason'           => $finalReason,
            'elapsed_seconds'  => $elapsedSeconds,
            'is_manual_cancel' => $isManualCancel,
            'is_missed_call'   => $isMissedCall,
        ]);
    }

    /**
     * 5. End Call (Either participant hangs up)
     * POST /api/calls/{call}/end
     */
    public function end(Request $request, mixed $call): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $callInstance = $this->findCall($call);
        if (!$callInstance) {
            return response()->json(['success' => false, 'message' => 'Call not found'], 404);
        }

        $targetUserId = ($callInstance->caller_id === $user->id) ? $callInstance->receiver_id : $callInstance->caller_id;

        try {
            $callInstance->update([
                'status'   => 'ended',
                'ended_at' => now(),
                'ended_by' => $user->id,
            ]);
        } catch (\Throwable $e) {
            try {
                $callInstance->status = 'ended';
                $callInstance->ended_at = now();
                $callInstance->ended_by = $user->id;
                $callInstance->save();
            } catch (\Throwable $e2) {}
        }

        try {
            \App\Models\CallSession::where('channel_name', $callInstance->room_id)
                ->orWhere('id', $callInstance->id)
                ->update([
                    'status'   => 'ended',
                    'ended_at' => now(),
                ]);
        } catch (\Throwable $e) {}

        // Broadcast CallEnded and CallEndedEvent to both parties
        try {
            event(new CallEnded($callInstance, $user->id, $targetUserId));
            event(new \App\Events\CallEndedEvent($callInstance, $user->id, $targetUserId));

            // 🟢 Auto-broadcast StreamResumeEvent if host was in a live stream
            $activeStreams = \App\Models\LiveStream::whereIn('host_id', [$callInstance->receiver_id, $callInstance->caller_id])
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
            'success'     => true,
            'call_id'     => $callInstance->id,
            'status'      => 'completed',
            'call_status' => 'completed',
        ]);
    }

    /**
     * 6. WebRTC SDP Offer Relay
     * POST /api/calls/{call}/offer
     */
    public function offer(Request $request, mixed $call): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $callInstance = $this->findCall($call);
        if (!$callInstance) {
            return response()->json(['success' => false, 'message' => 'Call not found'], 404);
        }

        $rawSdp = $request->input('sdp') ?? $request->input('description') ?? $request->input('payload');
        if (is_array($rawSdp)) {
            $sdp = $rawSdp['sdp'] ?? json_encode($rawSdp);
        } else {
            $sdp = (string) $rawSdp;
        }

        if (empty($sdp)) {
            return response()->json(['success' => false, 'message' => 'SDP offer is required'], 422);
        }

        $targetUserId = ($callInstance->caller_id === $user->id) ? $callInstance->receiver_id : $callInstance->caller_id;

        // Extract extra fields without modifying sdp
        $extraPayload = $request->except(['sdp', 'call_id', 'room_id', 'type', 'description', 'payload']);

        // Persist SDP offer to CallSignal so HTTP polling fallback reliably receives it
        try {
            $sessionId = CallSession::where('channel_name', $callInstance->room_id)->value('id') ?? $callInstance->id;
            CallSignal::create([
                'call_session_id' => $sessionId,
                'channel_name'    => $callInstance->room_id,
                'sender_id'       => $user->id,
                'receiver_id'     => (int) $targetUserId,
                'type'            => 'offer',
                'payload'         => array_merge($extraPayload, ['sdp' => $sdp, 'type' => 'offer', 'sender_id' => $user->id, 'sender_role' => ($callInstance->caller_id === $user->id ? 'caller' : 'receiver')]),
                'is_read'         => false,
            ]);
        } catch (\Throwable $e) {}

        // Broadcast unmodified SDP offer to receiver
        try {
            event(new WebRTCOffer(
                targetUserId: (int) $targetUserId,
                callId: (int) $callInstance->id,
                roomId: (string) $callInstance->room_id,
                sdp: $sdp,
                extraPayload: $extraPayload
            ));
        } catch (\Throwable $e) {}

        return response()->json([
            'success' => true,
            'message' => 'Offer relayed successfully',
            'call_id' => $callInstance->id,
        ]);
    }

    /**
     * 7. WebRTC SDP Answer Relay
     * POST /api/calls/{call}/answer
     */
    public function answer(Request $request, mixed $call): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $callInstance = $this->findCall($call);
        if (!$callInstance) {
            return response()->json(['success' => false, 'message' => 'Call not found'], 404);
        }

        $rawSdp = $request->input('sdp') ?? $request->input('description') ?? $request->input('payload');
        if (is_array($rawSdp)) {
            $sdp = $rawSdp['sdp'] ?? json_encode($rawSdp);
        } else {
            $sdp = (string) $rawSdp;
        }

        if (empty($sdp)) {
            return response()->json(['success' => false, 'message' => 'SDP answer is required'], 422);
        }

        $targetUserId = ($callInstance->caller_id === $user->id) ? $callInstance->receiver_id : $callInstance->caller_id;
        $extraPayload = $request->except(['sdp', 'call_id', 'room_id', 'type', 'description', 'payload']);

        // Persist SDP answer to CallSignal so HTTP polling fallback reliably receives it
        try {
            $sessionId = CallSession::where('channel_name', $callInstance->room_id)->value('id') ?? $callInstance->id;
            CallSignal::create([
                'call_session_id' => $sessionId,
                'channel_name'    => $callInstance->room_id,
                'sender_id'       => $user->id,
                'receiver_id'     => (int) $targetUserId,
                'type'            => 'answer',
                'payload'         => array_merge($extraPayload, ['sdp' => $sdp, 'type' => 'answer', 'sender_id' => $user->id, 'sender_role' => ($callInstance->caller_id === $user->id ? 'caller' : 'receiver')]),
                'is_read'         => false,
            ]);
        } catch (\Throwable $e) {}

        // Broadcast unmodified SDP answer to caller
        try {
            event(new WebRTCAnswer(
                targetUserId: (int) $targetUserId,
                callId: (int) $callInstance->id,
                roomId: (string) $callInstance->room_id,
                sdp: $sdp,
                extraPayload: $extraPayload
            ));
        } catch (\Throwable $e) {}

        return response()->json([
            'success' => true,
            'message' => 'Answer relayed successfully',
            'call_id' => $callInstance->id,
        ]);
    }

    /**
     * 8. WebRTC ICE Candidate Relay
     * POST /api/calls/{call}/ice-candidate
     */
    public function iceCandidate(Request $request, mixed $call): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $callInstance = $this->findCall($call);
        if (!$callInstance) {
            return response()->json(['success' => false, 'message' => 'Call not found'], 404);
        }

        $rawCandidate = $request->input('candidate') ?? $request->input('ice_candidate') ?? $request->input('payload');
        if (is_array($rawCandidate)) {
            $candidate = $rawCandidate['candidate'] ?? json_encode($rawCandidate);
            $sdpMid = $request->input('sdpMid') ?? $request->input('sdp_mid') ?? ($rawCandidate['sdpMid'] ?? $rawCandidate['sdp_mid'] ?? null);
            $sdpMLineIndex = $request->input('sdpMLineIndex') ?? $request->input('sdp_m_line_index') ?? ($rawCandidate['sdpMLineIndex'] ?? $rawCandidate['sdp_m_line_index'] ?? 0);
        } else {
            $candidate = (string) $rawCandidate;
            $sdpMid = $request->input('sdpMid') ?? $request->input('sdp_mid');
            $sdpMLineIndex = $request->input('sdpMLineIndex') ?? $request->input('sdp_m_line_index');
        }

        if (empty($candidate)) {
            return response()->json(['success' => false, 'message' => 'Candidate is required'], 422);
        }

        $targetUserId = ($callInstance->caller_id === $user->id) ? $callInstance->receiver_id : $callInstance->caller_id;
        $extraPayload = $request->except(['candidate', 'ice_candidate', 'sdpMid', 'sdp_mid', 'sdpMLineIndex', 'sdp_m_line_index', 'call_id', 'room_id', 'payload']);

        // Persist ICE candidate to CallSignal for HTTP polling fallback
        try {
            $sessionId = CallSession::where('channel_name', $callInstance->room_id)->value('id') ?? $callInstance->id;
            CallSignal::create([
                'call_session_id' => $sessionId,
                'channel_name'    => $callInstance->room_id,
                'sender_id'       => $user->id,
                'receiver_id'     => (int) $targetUserId,
                'type'            => 'candidate',
                'payload'         => array_merge($extraPayload, [
                    'candidate'     => $candidate,
                    'sdpMid'        => $sdpMid,
                    'sdpMLineIndex' => $sdpMLineIndex !== null ? (int)$sdpMLineIndex : 0,
                    'sender_id'     => $user->id,
                    'sender_role'   => ($callInstance->caller_id === $user->id ? 'caller' : 'receiver'),
                ]),
                'is_read'         => false,
            ]);
        } catch (\Throwable $e) {}

        // Broadcast unmodified ICE Candidate to the peer
        try {
            event(new WebRTCICECandidate(
                targetUserId: (int) $targetUserId,
                callId: (int) $callInstance->id,
                roomId: (string) $callInstance->room_id,
                candidate: $candidate,
                sdpMid: $sdpMid,
                sdpMLineIndex: $sdpMLineIndex !== null ? (int)$sdpMLineIndex : 0,
                extraPayload: $extraPayload
            ));
        } catch (\Throwable $e) {}

        return response()->json([
            'success' => true,
            'message' => 'ICE candidate relayed successfully',
        ]);
    }

    /**
     * 9. Unified WebRTC Signal Relay Endpoint
     * POST /api/calls/{call}/signal
     */
    public function signal(Request $request, mixed $call): JsonResponse
    {
        $type = strtolower($request->input('type', ''));

        if ($type === 'offer') {
            return $this->offer($request, $call);
        }

        if ($type === 'answer') {
            return $this->answer($request, $call);
        }

        if ($type === 'candidate' || $type === 'ice_candidate' || $type === 'ice-candidate' || $request->has('candidate')) {
            return $this->iceCandidate($request, $call);
        }

        return response()->json([
            'success' => false,
            'message' => 'Invalid signal type. Expected: offer, answer, or candidate'
        ], 422);
    }

    /**
     * 10. Call History
     * GET /api/calls
     */
    public function index(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $calls = Call::with([
            'caller:id,name,display_name,avatar,avatar_url',
            'receiver:id,name,display_name,avatar,avatar_url',
        ])
        ->forUser($user->id)
        ->orderByDesc('id')
        ->paginate($request->input('per_page', 20));

        return response()->json([
            'success' => true,
            'data'    => $calls,
        ]);
    }

    /**
     * 11. Call Details
     * GET /api/calls/{call}
     */
    public function show(Request $request, mixed $call): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $callInstance = $this->findCall($call);
        if (!$callInstance) {
            return response()->json(['success' => false, 'message' => 'Call not found'], 404);
        }

        $callInstance->load(['caller', 'receiver', 'endedBy']);

        return response()->json([
            'success' => true,
            'call'    => $callInstance,
        ]);
    }
}
