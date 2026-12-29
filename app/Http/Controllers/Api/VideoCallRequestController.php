<?php

namespace App\Http\Controllers\Api;

use App\Events\CallAccepted;
use App\Events\CallCancelled;
use App\Events\CallEnded;
use App\Events\CallIncoming;
use App\Events\CallMissed;
use App\Events\CallRejected;
use App\Events\UserAvailabilityUpdated;
use App\Http\Controllers\Controller;
use App\Models\BlockedUser;
use App\Models\CallSession;
use App\Models\CallSetting;
use App\Models\User;
use App\Models\UserAvailability;
use App\Models\VideoCallRequest;
use App\Models\VideoCallSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class VideoCallRequestController extends Controller
{
    /**
     * Resolve strictly authenticated user via Sanctum Bearer token.
     */
    protected function authenticate(Request $request): ?User
    {
        if ($user = $request->user('sanctum')) {
            return $user;
        }
        if (Auth::guard('sanctum')->check()) {
            return Auth::guard('sanctum')->user();
        }
        $token = $request->bearerToken();
        if ($token && class_exists(\Laravel\Sanctum\PersonalAccessToken::class)) {
            $pat = \Laravel\Sanctum\PersonalAccessToken::findToken(trim($token));
            if ($pat && $pat->tokenable instanceof User) {
                return $pat->tokenable;
            }
        }
        return null;
    }

    /**
     * POST /api/call/request
     * Send a manual video or audio call request with full validation & atomic locking.
     */
    public function requestCall(Request $request): JsonResponse
    {
        $caller = $this->authenticate($request);
        if (!$caller) {
            return response()->json(['status' => false, 'message' => 'Authentication required.'], 401);
        }

        $validated = $request->validate([
            'receiver_id' => 'required',
            'call_type'   => 'nullable|string|in:video,audio',
        ]);

        $callType = strtolower($validated['call_type'] ?? 'video');
        $config = CallSetting::getAllConfig();

        if (!($config['is_call_enabled'] ?? true)) {
            return response()->json(['status' => false, 'message' => 'Calling is currently disabled.'], 403);
        }
        if ($callType === 'video' && !($config['video_call_enabled'] ?? true)) {
            return response()->json(['status' => false, 'message' => 'Video calls are currently disabled by admin.'], 403);
        }
        if ($callType === 'audio' && !($config['voice_call_enabled'] ?? true)) {
            return response()->json(['status' => false, 'message' => 'Voice calls are currently disabled by admin.'], 403);
        }

        $receiver = User::where('id', $validated['receiver_id'])
            ->orWhere('account_id', $validated['receiver_id'])
            ->first();

        if (!$receiver || !$receiver->is_active || $receiver->is_locked) {
            return response()->json([
                'status'  => false,
                'code'    => 'USER_UNAVAILABLE',
                'message' => 'User is currently unavailable.',
            ], 404);
        }

        if ((int) $caller->id === (int) $receiver->id) {
            return response()->json([
                'status'  => false,
                'code'    => 'SELF_CALL_NOT_ALLOWED',
                'message' => 'You cannot call yourself.',
            ], 422);
        }

        // Bidirectional block check
        if (Schema::hasTable('blocked_users')) {
            $isBlocked = BlockedUser::where(function ($q) use ($caller, $receiver) {
                $q->where('user_id', $caller->id)->where('blocked_user_id', $receiver->id);
            })->orWhere(function ($q) use ($caller, $receiver) {
                $q->where('user_id', $receiver->id)->where('blocked_user_id', $caller->id);
            })->exists();

            if ($isBlocked) {
                return response()->json([
                    'status'  => false,
                    'code'    => 'USER_BLOCKED',
                    'message' => 'Cannot place a call to this user.',
                ], 403);
            }
        }

        $maxRingTime = max(10, (int) ($config['max_incoming_call_ring_time'] ?? 45));

        // Ensure caller is marked online
        $callerAvail = UserAvailability::firstOrCreate(
            ['user_id' => $caller->id],
            ['is_online' => true, 'availability' => UserAvailability::STATUS_AVAILABLE, 'last_seen' => now()]
        );
        if (!$callerAvail->is_online) {
            UserAvailability::syncStatus($caller, UserAvailability::STATUS_AVAILABLE, true);
        }

        // Atomic transaction with row locking to prevent duplicate / simultaneous incoming calls
        $result = DB::transaction(function () use ($caller, $receiver, $callType, $maxRingTime, $config) {
            // Lock receiver availability row
            $receiverAvail = UserAvailability::where('user_id', $receiver->id)->lockForUpdate()->first();
            $receiverOnline = $receiverAvail ? (bool) $receiverAvail->is_online : (bool) $receiver->is_online;
            $receiverStatus = $receiverAvail
                ? $receiverAvail->availability
                : ($receiverOnline ? ($receiver->is_busy ? 'busy' : 'available') : 'offline');

            if (!$receiverOnline || $receiverStatus === UserAvailability::STATUS_OFFLINE) {
                return ['error' => 'Receiver is currently offline.', 'code' => 'USER_OFFLINE', 'http' => 409];
            }
            if ($receiverStatus === UserAvailability::STATUS_DND) {
                return ['error' => 'User has Do Not Disturb enabled.', 'code' => 'USER_DND', 'http' => 409];
            }
            if ($receiverStatus === UserAvailability::STATUS_BUSY) {
                return ['error' => 'User is currently busy on another call.', 'code' => 'USER_BUSY', 'http' => 409];
            }

            // Expire any timed-out ringing requests for caller or receiver
            $staleCutoff = now()->subSeconds($maxRingTime);
            VideoCallRequest::where('status', VideoCallRequest::STATUS_RINGING)
                ->where('created_at', '<', $staleCutoff)
                ->where(function ($q) use ($caller, $receiver) {
                    $q->whereIn('receiver_id', [$caller->id, $receiver->id])
                      ->orWhereIn('caller_id', [$caller->id, $receiver->id]);
                })
                ->update(['status' => VideoCallRequest::STATUS_MISSED, 'ended_at' => now()]);

            // Prevent duplicate ringing request from same caller to same receiver
            $duplicate = VideoCallRequest::where('caller_id', $caller->id)
                ->where('receiver_id', $receiver->id)
                ->where('status', VideoCallRequest::STATUS_RINGING)
                ->lockForUpdate()
                ->first();

            if ($duplicate) {
                return ['error' => 'A call request is already ringing for this user.', 'code' => 'DUPLICATE_CALL_REQUEST', 'http' => 409, 'existing_id' => $duplicate->id];
            }

            // Prevent simultaneous incoming calls to the same receiver
            $receiverBusyCall = VideoCallRequest::where(function ($q) use ($receiver) {
                    $q->where('receiver_id', $receiver->id)->orWhere('caller_id', $receiver->id);
                })
                ->whereIn('status', [VideoCallRequest::STATUS_RINGING, VideoCallRequest::STATUS_ACCEPTED])
                ->lockForUpdate()
                ->exists();

            if ($receiverBusyCall) {
                return ['error' => 'User is already in another call.', 'code' => 'USER_IN_CALL', 'http' => 409];
            }

            // Prevent caller from initiating multiple calls simultaneously
            $callerBusyCall = VideoCallRequest::where(function ($q) use ($caller) {
                    $q->where('caller_id', $caller->id)->orWhere('receiver_id', $caller->id);
                })
                ->whereIn('status', [VideoCallRequest::STATUS_RINGING, VideoCallRequest::STATUS_ACCEPTED])
                ->lockForUpdate()
                ->exists();

            if ($callerBusyCall) {
                return ['error' => 'You already have an active or ringing call.', 'code' => 'CALLER_BUSY', 'http' => 409];
            }

            $roomId = 'room_' . $caller->id . '_' . $receiver->id . '_' . Str::lower(Str::random(10));

            // Create companion CallSession so existing WebRTC / Agora signaling stays 100% compatible
            $legacySession = null;
            if (Schema::hasTable('call_sessions')) {
                $rate = $callType === 'video'
                    ? (int) ($receiver->video_call_rate ?: ($config['video_call_rate_per_minute'] ?? 100))
                    : (int) ($config['audio_call_rate_per_minute'] ?? 100);

                $legacySession = CallSession::create([
                    'caller_id'        => $caller->id,
                    'receiver_id'      => $receiver->id,
                    'channel_name'     => $roomId,
                    'call_type'        => $callType,
                    'status'           => 'ringing',
                    'rate_per_minute'  => $rate,
                    'is_random_match'  => false,
                ]);
            }

            $callRequest = VideoCallRequest::create([
                'caller_id'       => $caller->id,
                'receiver_id'     => $receiver->id,
                'call_type'       => $callType,
                'status'          => VideoCallRequest::STATUS_RINGING,
                'room_id'         => $roomId,
                'call_session_id' => $legacySession?->id,
            ]);

            return ['call_request' => $callRequest, 'legacy_session' => $legacySession];
        });

        if (isset($result['error'])) {
            return response()->json([
                'status'  => false,
                'code'    => $result['code'],
                'message' => $result['error'],
                'data'    => isset($result['existing_id']) ? ['call_request_id' => $result['existing_id']] : null,
            ], $result['http']);
        }

        /** @var VideoCallRequest $callRequest */
        $callRequest = $result['call_request'];
        $callRequest->load(['caller', 'receiver']);

        // Broadcast real-time incoming call event to receiver
        try {
            broadcast(new CallIncoming($callRequest, $caller->id, $receiver->id));
        } catch (\Throwable $e) {
            // Non-blocking broadcast fallback
        }

        return response()->json([
            'status'  => true,
            'message' => 'Call request sent.',
            'data'    => [
                'id'               => (int) $callRequest->id,
                'call_request_id'  => (int) $callRequest->id,
                'call_id'          => (int) ($callRequest->call_session_id ?: $callRequest->id),
                'call_session_id'  => $callRequest->call_session_id ? (int) $callRequest->call_session_id : null,
                'room_id'          => $callRequest->room_id,
                'channel_name'     => $callRequest->room_id,
                'call_type'        => $callRequest->call_type,
                'status'           => $callRequest->status,
                'max_ring_time'    => $maxRingTime,
                'rate_per_minute'  => (int) ($receiver->video_call_rate ?: ($config['video_call_rate_per_minute'] ?? 100)),
                'ice_servers'      => CallSetting::getIceServers(),
                'receiver'         => [
                    'id'           => (int) $receiver->id,
                    'account_id'   => (string) ($receiver->account_id ?: $receiver->id),
                    'name'         => (string) ($receiver->display_name ?: $receiver->name),
                    'avatar_url'   => $receiver->avatar_url,
                    'country'      => (string) ($receiver->country ?: 'Global'),
                ],
                'created_at'       => $callRequest->created_at?->toIso8601String(),
            ],
        ], 201);
    }

    /**
     * GET /api/call/status/{id}
     * Returns current status of a call request, automatically enforcing ring timeout.
     */
    public function status(Request $request, $id): JsonResponse
    {
        $user = $this->authenticate($request);
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Authentication required.'], 401);
        }

        $callRequest = VideoCallRequest::with('session')
            ->where('id', $id)
            ->orWhere('call_session_id', $id)
            ->first();

        if (!$callRequest) {
            return response()->json(['status' => false, 'message' => 'Call request not found.'], 404);
        }

        if ((int) $callRequest->caller_id !== (int) $user->id && (int) $callRequest->receiver_id !== (int) $user->id) {
            return response()->json(['status' => false, 'message' => 'Unauthorized access to call status.'], 403);
        }

        // Enforce maximum ring time timeout
        $config = CallSetting::getAllConfig();
        $maxRingTime = max(10, (int) ($config['max_incoming_call_ring_time'] ?? 45));

        if (
            $callRequest->status === VideoCallRequest::STATUS_RINGING &&
            $callRequest->created_at &&
            $callRequest->created_at->diffInSeconds(now()) >= $maxRingTime
        ) {
            $callRequest->update([
                'status'   => VideoCallRequest::STATUS_MISSED,
                'ended_at' => now(),
            ]);
            if ($callRequest->call_session_id) {
                CallSession::where('id', $callRequest->call_session_id)->update([
                    'status'   => 'missed',
                    'ended_at' => now(),
                ]);
            }
            try {
                broadcast(new CallMissed(
                    (int) $callRequest->id,
                    (int) $callRequest->caller_id,
                    (int) $callRequest->receiver_id,
                    (string) $callRequest->room_id,
                    'timeout'
                ));
            } catch (\Throwable $e) {}
        }

        return response()->json([
            'status' => true,
            'data'   => [
                'id'              => (int) $callRequest->id,
                'call_request_id' => (int) $callRequest->id,
                'call_id'         => (int) ($callRequest->call_session_id ?: $callRequest->id),
                'caller_id'       => (int) $callRequest->caller_id,
                'receiver_id'     => (int) $callRequest->receiver_id,
                'call_type'       => $callRequest->call_type,
                'room_id'         => $callRequest->room_id,
                'channel_name'    => $callRequest->room_id,
                'status'          => $callRequest->status,
                'is_ringing'      => $callRequest->status === VideoCallRequest::STATUS_RINGING,
                'is_active'       => $callRequest->status === VideoCallRequest::STATUS_ACCEPTED,
                'session_id'      => $callRequest->session?->id,
                'session_status'  => $callRequest->session?->status,
                'duration'        => (int) ($callRequest->session?->duration ?? 0),
                'started_at'      => $callRequest->started_at?->toIso8601String(),
                'ended_at'        => $callRequest->ended_at?->toIso8601String(),
            ],
        ]);
    }

    /**
     * POST /api/call/accept/{id}
     * Atomic DB-locked accept that establishes the video_call_sessions record and sets both users busy.
     */
    public function accept(Request $request, $id): JsonResponse
    {
        $receiver = $this->authenticate($request);
        if (!$receiver) {
            return response()->json(['status' => false, 'message' => 'Authentication required.'], 401);
        }

        $config = CallSetting::getAllConfig();
        $maxRingTime = max(10, (int) ($config['max_incoming_call_ring_time'] ?? 45));

        $result = DB::transaction(function () use ($receiver, $id, $maxRingTime) {
            $callRequest = VideoCallRequest::where('id', $id)
                ->orWhere('call_session_id', $id)
                ->lockForUpdate()
                ->first();

            if (!$callRequest) {
                return ['error' => 'Call request not found.', 'http' => 404];
            }

            if ((int) $callRequest->receiver_id !== (int) $receiver->id) {
                return ['error' => 'Only the call receiver can accept this call.', 'http' => 403];
            }

            if ($callRequest->status !== VideoCallRequest::STATUS_RINGING) {
                return ['error' => 'Call is no longer ringing (status: ' . $callRequest->status . ').', 'http' => 409];
            }

            if ($callRequest->created_at && $callRequest->created_at->diffInSeconds(now()) > $maxRingTime + 3) {
                $callRequest->update(['status' => VideoCallRequest::STATUS_MISSED, 'ended_at' => now()]);
                return ['error' => 'Call request has timed out.', 'http' => 408];
            }

            $now = now();
            $callRequest->update([
                'status'     => VideoCallRequest::STATUS_ACCEPTED,
                'started_at' => $now,
            ]);

            if ($callRequest->call_session_id) {
                CallSession::where('id', $callRequest->call_session_id)->update([
                    'status'      => 'connected',
                    'answered_at' => $now,
                    'started_at'  => $now,
                ]);
            }

            $session = VideoCallSession::updateOrCreate(
                ['call_request_id' => $callRequest->id],
                [
                    'caller_id'  => $callRequest->caller_id,
                    'receiver_id'=> $callRequest->receiver_id,
                    'room_id'    => $callRequest->room_id,
                    'status'     => VideoCallSession::STATUS_ACTIVE,
                    'started_at' => $now,
                ]
            );

            // Mark both caller and receiver as busy
            $caller = User::find($callRequest->caller_id);
            if ($caller) {
                UserAvailability::syncStatus($caller, UserAvailability::STATUS_BUSY, true);
            }
            UserAvailability::syncStatus($receiver, UserAvailability::STATUS_BUSY, true);

            return ['call_request' => $callRequest, 'session' => $session, 'caller' => $caller];
        });

        if (isset($result['error'])) {
            return response()->json(['status' => false, 'message' => $result['error']], $result['http']);
        }

        /** @var VideoCallRequest $callRequest */
        $callRequest = $result['call_request'];
        /** @var VideoCallSession $session */
        $session = $result['session'];
        $caller = $result['caller'];

        try {
            broadcast(new CallAccepted($callRequest));
            if ($caller) {
                broadcast(new UserAvailabilityUpdated($caller, 'user.busy', true, UserAvailability::STATUS_BUSY));
            }
            broadcast(new UserAvailabilityUpdated($receiver, 'user.busy', true, UserAvailability::STATUS_BUSY));
        } catch (\Throwable $e) {}

        return response()->json([
            'status'  => true,
            'message' => 'Call accepted.',
            'data'    => [
                'id'              => (int) $callRequest->id,
                'call_request_id' => (int) $callRequest->id,
                'call_id'         => (int) ($callRequest->call_session_id ?: $callRequest->id),
                'session_id'      => (int) $session->id,
                'room_id'         => $callRequest->room_id,
                'channel_name'    => $callRequest->room_id,
                'call_type'       => $callRequest->call_type,
                'status'          => VideoCallRequest::STATUS_ACCEPTED,
                'ice_servers'     => CallSetting::getIceServers(),
                'started_at'      => $callRequest->started_at?->toIso8601String(),
            ],
        ]);
    }

    /**
     * POST /api/call/reject/{id}
     * Reject an incoming call request.
     */
    public function reject(Request $request, $id): JsonResponse
    {
        $user = $this->authenticate($request);
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Authentication required.'], 401);
        }

        $callRequest = VideoCallRequest::where('id', $id)
            ->orWhere('call_session_id', $id)
            ->first();

        if (!$callRequest) {
            return response()->json(['status' => false, 'message' => 'Call request not found.'], 404);
        }

        if ((int) $callRequest->receiver_id !== (int) $user->id && (int) $callRequest->caller_id !== (int) $user->id) {
            return response()->json(['status' => false, 'message' => 'Unauthorized.'], 403);
        }

        if ($callRequest->status === VideoCallRequest::STATUS_RINGING) {
            $callRequest->update([
                'status'   => VideoCallRequest::STATUS_REJECTED,
                'ended_at' => now(),
            ]);

            if ($callRequest->call_session_id) {
                CallSession::where('id', $callRequest->call_session_id)->update([
                    'status'   => 'rejected',
                    'ended_at' => now(),
                ]);
            }

            try {
                broadcast(new CallRejected($callRequest));
            } catch (\Throwable $e) {}
        }

        return response()->json([
            'status'  => true,
            'message' => 'Call rejected.',
            'data'    => [
                'id'     => (int) $callRequest->id,
                'status' => $callRequest->status,
            ],
        ]);
    }

    /**
     * POST /api/call/cancel/{id}
     * Caller cancels a ringing call request.
     */
    public function cancel(Request $request, $id): JsonResponse
    {
        $user = $this->authenticate($request);
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Authentication required.'], 401);
        }

        $callRequest = VideoCallRequest::where('id', $id)
            ->orWhere('call_session_id', $id)
            ->first();

        if (!$callRequest) {
            return response()->json(['status' => false, 'message' => 'Call request not found.'], 404);
        }

        if ((int) $callRequest->caller_id !== (int) $user->id) {
            return response()->json(['status' => false, 'message' => 'Only caller can cancel a ringing call.'], 403);
        }

        if ($callRequest->status === VideoCallRequest::STATUS_RINGING) {
            $callRequest->update([
                'status'   => VideoCallRequest::STATUS_CANCELLED,
                'ended_at' => now(),
            ]);

            if ($callRequest->call_session_id) {
                CallSession::where('id', $callRequest->call_session_id)->update([
                    'status'   => 'cancelled',
                    'ended_at' => now(),
                ]);
            }

            try {
                broadcast(new CallCancelled($callRequest));
            } catch (\Throwable $e) {}
        }

        return response()->json([
            'status'  => true,
            'message' => 'Call cancelled.',
            'data'    => [
                'id'     => (int) $callRequest->id,
                'status' => $callRequest->status,
            ],
        ]);
    }

    /**
     * POST /api/call/end/{id}
     * End an active call, compute duration, restore availability to available, and broadcast call.ended.
     */
    public function end(Request $request, $id): JsonResponse
    {
        $user = $this->authenticate($request);
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Authentication required.'], 401);
        }

        $reason = (string) $request->input('reason', 'completed');
        if (!in_array($reason, ['completed', 'disconnect', 'rejected', 'timeout', 'cancelled'], true)) {
            $reason = 'completed';
        }

        $result = DB::transaction(function () use ($user, $id, $reason) {
            $callRequest = VideoCallRequest::where('id', $id)
                ->orWhere('call_session_id', $id)
                ->lockForUpdate()
                ->first();

            if (!$callRequest) {
                return ['error' => 'Call not found.', 'http' => 404];
            }

            if ((int) $callRequest->caller_id !== (int) $user->id && (int) $callRequest->receiver_id !== (int) $user->id) {
                return ['error' => 'Unauthorized.', 'http' => 403];
            }

            $now = now();
            $duration = $callRequest->started_at
                ? max(0, (int) $callRequest->started_at->diffInSeconds($now))
                : 0;

            if ($callRequest->status === VideoCallRequest::STATUS_RINGING) {
                $callRequest->update([
                    'status'   => (int) $callRequest->caller_id === (int) $user->id
                        ? VideoCallRequest::STATUS_CANCELLED
                        : VideoCallRequest::STATUS_REJECTED,
                    'ended_at' => $now,
                ]);
            } else {
                $callRequest->update(['ended_at' => $now]);
            }

            $session = VideoCallSession::where('call_request_id', $callRequest->id)->first();
            if ($session) {
                $session->update([
                    'status'       => VideoCallSession::STATUS_COMPLETED,
                    'duration'     => $duration,
                    'ended_reason' => $reason,
                    'ended_at'     => $now,
                ]);
            }

            if ($callRequest->call_session_id) {
                CallSession::where('id', $callRequest->call_session_id)->update([
                    'status'           => 'ended',
                    'duration_seconds' => $duration,
                    'ended_at'         => $now,
                ]);
            }

            // Restore availability from busy -> available for both participants
            $restoredUsers = [];
            foreach ([$callRequest->caller_id, $callRequest->receiver_id] as $uid) {
                $participant = User::find($uid);
                $avail = UserAvailability::where('user_id', $uid)->first();
                if ($participant && $avail && $avail->availability === UserAvailability::STATUS_BUSY) {
                    UserAvailability::syncStatus($participant, UserAvailability::STATUS_AVAILABLE, true);
                    $restoredUsers[] = $participant;
                }
            }

            return [
                'call_request'   => $callRequest,
                'duration'       => $duration,
                'restored_users' => $restoredUsers,
            ];
        });

        if (isset($result['error'])) {
            return response()->json(['status' => false, 'message' => $result['error']], $result['http']);
        }

        /** @var VideoCallRequest $callRequest */
        $callRequest = $result['call_request'];
        try {
            broadcast(new CallEnded($callRequest));
            foreach ($result['restored_users'] as $u) {
                broadcast(new UserAvailabilityUpdated($u, 'user.available', true, UserAvailability::STATUS_AVAILABLE));
            }
        } catch (\Throwable $e) {}

        return response()->json([
            'status'  => true,
            'message' => 'Call ended.',
            'data'    => [
                'id'           => (int) $callRequest->id,
                'status'       => $callRequest->status,
                'duration'     => (int) $result['duration'],
                'ended_reason' => $reason,
            ],
        ]);
    }

    /**
     * GET /api/call/history
     * Returns authenticated user's call history from video_call_requests & video_call_sessions.
     */
    public function history(Request $request): JsonResponse
    {
        $user = $this->authenticate($request);
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Authentication required.'], 401);
        }

        $perPage = max(5, min(50, (int) $request->query('per_page', 20)));
        $paginator = VideoCallRequest::with(['caller', 'receiver', 'session'])
            ->where(function ($q) use ($user) {
                $q->where('caller_id', $user->id)->orWhere('receiver_id', $user->id);
            })
            ->orderByDesc('created_at')
            ->paginate($perPage);

        $items = collect($paginator->items())->map(function (VideoCallRequest $req) use ($user) {
            $isOutgoing = (int) $req->caller_id === (int) $user->id;
            $partner = $isOutgoing ? $req->receiver : $req->caller;
            $duration = (int) ($req->session?->duration ?? 0);

            return [
                'id'               => (int) $req->id,
                'call_id'          => (int) ($req->call_session_id ?: $req->id),
                'call_type'        => $req->call_type,
                'direction'        => $isOutgoing ? 'outgoing' : 'incoming',
                'status'           => $req->status,
                'duration_seconds' => $duration,
                'formatted_duration' => sprintf('%02d:%02d', floor($duration / 60), $duration % 60),
                'ended_reason'     => $req->session?->ended_reason,
                'started_at'       => $req->started_at?->toIso8601String(),
                'ended_at'         => $req->ended_at?->toIso8601String(),
                'created_at'       => $req->created_at?->toIso8601String(),
                'partner_id'       => $partner ? (int) $partner->id : null,
                'partner'          => $partner ? [
                    'id'           => (int) $partner->id,
                    'account_id'   => (string) ($partner->account_id ?: $partner->id),
                    'name'         => (string) ($partner->display_name ?: $partner->name),
                    'display_name' => (string) ($partner->display_name ?: $partner->name),
                    'avatar_url'   => $partner->avatar_url,
                    'country'      => (string) ($partner->country ?: 'Global'),
                    'is_online'    => (bool) $partner->is_online,
                    'video_rate'   => (int) ($partner->video_call_rate ?: 100),
                ] : null,
            ];
        })->values();

        return response()->json([
            'status' => true,
            'data'   => $items,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
            ],
        ]);
    }
}
