<?php

namespace App\Http\Controllers\Api;

use App\Events\CohostRealtimeEvent;
use App\Http\Controllers\Controller;
use App\Models\CohostInvitation;
use App\Models\CohostParticipant;
use App\Models\CohostSession;
use App\Models\CohostSessionEvent;
use App\Models\LiveParticipant;
use App\Models\LiveStream;
use App\Models\User;
use App\Services\Cohost\CohostRtcProviderResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CohostApiController extends Controller
{
    public function __construct(
        protected CohostRtcProviderResolver $rtcResolver
    ) {}

    protected function resolveUser(Request $request): ?User
    {
        if ($u = $request->user('sanctum') ?? $request->user()) return $u;
        if (Auth::guard('sanctum')->check()) return Auth::guard('sanctum')->user();

        $token = $request->bearerToken() ?: $request->header('Authorization');
        if ($token && class_exists('\Laravel\Sanctum\PersonalAccessToken')) {
            $clean = trim(str_replace(['Bearer', 'bearer'], '', $token));
            $pat = \Laravel\Sanctum\PersonalAccessToken::findToken($clean);
            if ($pat && $pat->tokenable) return $pat->tokenable;
        }
        return null;
    }

    protected function formatUser(?User $user): ?array
    {
        if (!$user) return null;
        return [
            'id'           => $user->id,
            'account_id'   => $user->account_id,
            'name'         => $user->display_name ?? $user->name ?? "User #{$user->id}",
            'avatar_url'   => $user->avatar_url,
            'country'      => $user->country,
            'is_online'    => (bool) $user->is_online,
            'is_verified'  => (bool) ($user->is_verified ?? false),
        ];
    }

    protected function formatSession(CohostSession $session): array
    {
        $session->loadMissing(['hostA', 'hostB', 'participants.user', 'liveStream']);
        return [
            'id'             => $session->id,
            'session_id'     => $session->id,
            'live_stream_id' => $session->live_stream_id,
            'live_room_id'   => $session->live_stream_id,
            'host_a_id'      => $session->host_a_id,
            'host_b_id'      => $session->host_b_id,
            'host_a'         => $this->formatUser($session->hostA),
            'host_b'         => $this->formatUser($session->hostB),
            'rtc_provider'   => $session->rtc_provider,
            'rtc_room_name'  => $session->rtc_room_name,
            'channel_name'   => $session->rtc_room_name,
            'status'         => $session->status,
            'started_at'     => $session->started_at?->toIso8601String(),
            'ended_at'       => $session->ended_at?->toIso8601String(),
            'created_at'     => $session->created_at?->toIso8601String(),
            'updated_at'     => $session->updated_at?->toIso8601String(),
            'participants'   => $session->participants->map(fn($p) => [
                'user_id'           => $p->user_id,
                'role'              => $p->role,
                'connection_status' => $p->connection_status,
                'is_muted'          => (bool) $p->is_muted,
                'is_camera_off'     => (bool) $p->is_camera_off,
                'joined_at'         => $p->joined_at?->toIso8601String(),
                'left_at'           => $p->left_at?->toIso8601String(),
                'user'              => $this->formatUser($p->user),
            ])->values(),
        ];
    }

    protected function emitEvent(
        string $eventName,
        array $payload,
        ?int $liveRoomId = null,
        ?int $sessionId = null,
        array $targetUserIds = [],
        ?int $actorUserId = null
    ): string {
        $eventUuid = (string) Str::uuid();

        try {
            CohostSessionEvent::create([
                'event_uuid'        => $eventUuid,
                'cohost_session_id' => $sessionId,
                'live_stream_id'    => $liveRoomId,
                'actor_user_id'     => $actorUserId,
                'event_type'        => $eventName,
                'payload'           => $payload,
            ]);
        } catch (\Throwable $e) {}

        try {
            broadcast(new CohostRealtimeEvent(
                eventName: $eventName,
                eventId: $eventUuid,
                data: $payload,
                liveRoomId: $liveRoomId,
                sessionId: $sessionId,
                targetUserIds: $targetUserIds
            ));
        } catch (\Throwable $e) {}

        return $eventUuid;
    }

    /**
     * Auto-expire stale pending invitations and broadcast CohostInvitationExpired.
     */
    protected function expireStaleInvitations(): void
    {
        $expired = CohostInvitation::where('status', 'pending')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->get();

        foreach ($expired as $inv) {
            $inv->update(['status' => 'expired', 'responded_at' => now()]);
            $this->emitEvent(
                'CohostInvitationExpired',
                [
                    'invitation_id'  => $inv->id,
                    'live_stream_id' => $inv->live_stream_id,
                    'inviter_id'     => $inv->inviter_id,
                    'invitee_id'     => $inv->invitee_id,
                    'status'         => 'expired',
                ],
                $inv->live_stream_id,
                null,
                [$inv->inviter_id, $inv->invitee_id]
            );
        }
    }

    protected function userHasActiveSession(int $userId): bool
    {
        return CohostSession::whereIn('status', ['pending', 'active'])
            ->where(fn($q) => $q->where('host_a_id', $userId)->orWhere('host_b_id', $userId))
            ->exists();
    }

    /* ==================== 1. ELIGIBLE HOSTS LIST ==================== */

    public function eligibleHosts(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);

        $this->expireStaleInvitations();

        $busyUserIds = CohostSession::whereIn('status', ['pending', 'active'])
            ->get(['host_a_id', 'host_b_id'])
            ->flatMap(fn($s) => [$s->host_a_id, $s->host_b_id])
            ->unique()
            ->values()
            ->all();

        $search = trim((string) $request->input('search', ''));
        $query = User::where('id', '!=', $user->id)
            ->where('is_online', true)
            ->where('is_locked', false)
            ->whereNotIn('id', $busyUserIds);

        if ($search !== '') {
            $query->where(fn($q) => $q->where('name', 'LIKE', "%{$search}%")->orWhere('display_name', 'LIKE', "%{$search}%")->orWhere('account_id', 'LIKE', "%{$search}%"));
        }

        $hosts = $query->orderByDesc('last_seen_at')->limit(40)->get()->map(fn($u) => $this->formatUser($u));

        return response()->json(['status' => true, 'data' => $hosts]);
    }

    /* ==================== 2. INVITATION ENDPOINTS ==================== */

    public function invite(Request $request): JsonResponse
    {
        $inviter = $this->resolveUser($request);
        if (!$inviter) return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);

        $request->validate([
            'live_stream_id' => 'required|integer|exists:live_streams,id',
            'invitee_id'     => 'required|integer|exists:users,id',
            'expires_in'     => 'nullable|integer|min:15|max:120',
        ]);

        $this->expireStaleInvitations();

        $inviteeId = (int) $request->invitee_id;
        if ($inviteeId === (int) $inviter->id) {
            return response()->json(['status' => false, 'message' => 'You cannot invite yourself to co-host.'], 422);
        }

        $liveStream = LiveStream::findOrFail((int) $request->live_stream_id);
        if ((int) $liveStream->host_id !== (int) $inviter->id) {
            return response()->json(['status' => false, 'message' => 'Only the live room host can send Co-host invitations.'], 403);
        }
        if (!in_array($liveStream->status, ['live', 'active'], true)) {
            return response()->json(['status' => false, 'message' => 'Live session is not active.'], 422);
        }

        $invitee = User::findOrFail($inviteeId);
        if (!$invitee->is_online || $invitee->is_locked) {
            return response()->json(['status' => false, 'message' => 'Target host is currently unavailable or offline.'], 422);
        }

        if ($this->userHasActiveSession($inviter->id) || $this->userHasActiveSession($inviteeId)) {
            return response()->json(['status' => false, 'message' => 'One of the hosts is already in an active Co-host session.'], 409);
        }

        $duplicate = CohostInvitation::where('live_stream_id', $liveStream->id)
            ->where('inviter_id', $inviter->id)
            ->where('invitee_id', $inviteeId)
            ->where('status', 'pending')
            ->first();
        if ($duplicate) {
            return response()->json(['status' => false, 'message' => 'A pending invitation already exists for this host.'], 409);
        }

        $provider = $this->rtcResolver->resolveProvider($liveStream);
        $ttl = (int) $request->input('expires_in', 45);

        $invitation = CohostInvitation::create([
            'live_stream_id' => $liveStream->id,
            'inviter_id'     => $inviter->id,
            'invitee_id'     => $inviteeId,
            'rtc_provider'   => $provider,
            'channel_name'   => $liveStream->channel_name,
            'status'         => 'pending',
            'expires_at'     => now()->addSeconds($ttl),
        ]);

        $payload = [
            'invitation_id'  => $invitation->id,
            'live_stream_id' => $liveStream->id,
            'rtc_provider'   => $provider,
            'channel_name'   => $liveStream->channel_name,
            'inviter_id'     => $inviter->id,
            'invitee_id'     => $inviteeId,
            'inviter'        => $this->formatUser($inviter),
            'invitee'        => $this->formatUser($invitee),
            'status'         => 'pending',
            'expires_at'     => $invitation->expires_at->toIso8601String(),
            'expires_in'     => $ttl,
        ];

        $this->emitEvent('CohostInvitationReceived', $payload, $liveStream->id, null, [$inviteeId], $inviter->id);

        return response()->json([
            'status'  => true,
            'message' => 'Co-host invitation sent!',
            'data'    => $payload,
        ], 201);
    }

    public function accept(Request $request): JsonResponse
    {
        $invitee = $this->resolveUser($request);
        if (!$invitee) return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);

        $request->validate(['invitation_id' => 'required|integer|exists:cohost_invitations,id']);
        $this->expireStaleInvitations();

        $invitation = CohostInvitation::with(['liveStream', 'inviter'])->findOrFail((int) $request->invitation_id);

        if ((int) $invitation->invitee_id !== (int) $invitee->id) {
            return response()->json(['status' => false, 'message' => 'Unauthorized invitation acceptance.'], 403);
        }
        if ($invitation->status !== 'pending') {
            return response()->json(['status' => false, 'message' => "Invitation is already {$invitation->status}."], 422);
        }

        $liveStream = $invitation->liveStream;
        if (!$liveStream || !in_array($liveStream->status, ['live', 'active'], true)) {
            $invitation->update(['status' => 'expired', 'responded_at' => now()]);
            return response()->json(['status' => false, 'message' => 'Live session is no longer active.'], 422);
        }

        if ($this->userHasActiveSession($invitee->id) || $this->userHasActiveSession($invitation->inviter_id)) {
            return response()->json(['status' => false, 'message' => 'A host is already in another active Co-host session.'], 409);
        }

        $provider = $this->rtcResolver->resolveProvider($liveStream);

        $session = DB::transaction(function () use ($invitation, $liveStream, $invitee, $provider) {
            $invitation->update([
                'status'       => 'accepted',
                'responded_at' => now(),
            ]);

            $session = CohostSession::create([
                'live_stream_id' => $liveStream->id,
                'host_a_id'      => $invitation->inviter_id,
                'host_b_id'      => $invitee->id,
                'rtc_provider'   => $provider,
                'rtc_room_name'  => $liveStream->channel_name,
                'status'         => 'pending', // Becomes 'active' once Host B confirms RTC join
            ]);

            CohostParticipant::create([
                'cohost_session_id' => $session->id,
                'user_id'           => $invitation->inviter_id,
                'role'              => 'host_a',
                'connection_status' => 'connected',
                'joined_at'         => now(),
            ]);

            CohostParticipant::create([
                'cohost_session_id' => $session->id,
                'user_id'           => $invitee->id,
                'role'              => 'host_b',
                'connection_status' => 'connecting',
            ]);

            // Mirror into existing live_participants table for single-host compatibility
            LiveParticipant::updateOrCreate(
                ['live_stream_id' => $liveStream->id, 'user_id' => $invitee->id],
                ['role' => 'guest', 'video_enabled' => true, 'joined_at' => now(), 'left_at' => null]
            );

            return $session;
        });

        $hostBCredentials = $this->rtcResolver->generateCredentials($liveStream, $invitee, $provider);
        $sessionData = $this->formatSession($session);

        $this->emitEvent(
            'CohostInvitationAccepted',
            [
                'invitation_id' => $invitation->id,
                'session'       => $sessionData,
                'status'        => 'accepted',
            ],
            $liveStream->id,
            $session->id,
            [$invitation->inviter_id, $invitee->id],
            $invitee->id
        );

        $this->emitEvent(
            'CohostSessionCreated',
            [
                'session' => $sessionData,
                'status'  => 'pending',
            ],
            $liveStream->id,
            $session->id,
            [$invitation->inviter_id, $invitee->id],
            $invitee->id
        );

        return response()->json([
            'status'          => true,
            'message'         => 'Invitation accepted. Connecting to RTC room...',
            'data'            => [
                'session'         => $sessionData,
                'rtc_credentials' => $hostBCredentials,
            ],
        ]);
    }

    public function reject(Request $request): JsonResponse
    {
        $invitee = $this->resolveUser($request);
        if (!$invitee) return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);

        $request->validate(['invitation_id' => 'required|integer|exists:cohost_invitations,id']);
        $inv = CohostInvitation::findOrFail((int) $request->invitation_id);

        if ((int) $inv->invitee_id !== (int) $invitee->id) {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 403);
        }
        if ($inv->status !== 'pending') {
            return response()->json(['status' => false, 'message' => "Invitation already {$inv->status}."], 422);
        }

        $inv->update(['status' => 'rejected', 'responded_at' => now()]);

        $this->emitEvent(
            'CohostInvitationRejected',
            [
                'invitation_id'  => $inv->id,
                'live_stream_id' => $inv->live_stream_id,
                'inviter_id'     => $inv->inviter_id,
                'invitee_id'     => $inv->invitee_id,
                'status'         => 'rejected',
            ],
            $inv->live_stream_id,
            null,
            [$inv->inviter_id],
            $invitee->id
        );

        return response()->json(['status' => true, 'message' => 'Invitation rejected.']);
    }

    public function cancel(Request $request): JsonResponse
    {
        $inviter = $this->resolveUser($request);
        if (!$inviter) return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);

        $request->validate(['invitation_id' => 'required|integer|exists:cohost_invitations,id']);
        $inv = CohostInvitation::findOrFail((int) $request->invitation_id);

        if ((int) $inv->inviter_id !== (int) $inviter->id) {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 403);
        }
        if ($inv->status !== 'pending') {
            return response()->json(['status' => false, 'message' => "Invitation already {$inv->status}."], 422);
        }

        $inv->update(['status' => 'cancelled', 'responded_at' => now()]);

        $this->emitEvent(
            'CohostInvitationCancelled',
            [
                'invitation_id'  => $inv->id,
                'live_stream_id' => $inv->live_stream_id,
                'inviter_id'     => $inv->inviter_id,
                'invitee_id'     => $inv->invitee_id,
                'status'         => 'cancelled',
            ],
            $inv->live_stream_id,
            null,
            [$inv->invitee_id],
            $inviter->id
        );

        return response()->json(['status' => true, 'message' => 'Invitation cancelled.']);
    }

    public function invitations(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);

        $this->expireStaleInvitations();

        $incoming = CohostInvitation::with(['inviter', 'liveStream'])
            ->where('invitee_id', $user->id)
            ->where('status', 'pending')
            ->latest()
            ->get()
            ->map(fn($inv) => [
                'invitation_id'  => $inv->id,
                'live_stream_id' => $inv->live_stream_id,
                'rtc_provider'   => $inv->rtc_provider,
                'channel_name'   => $inv->channel_name,
                'inviter'        => $this->formatUser($inv->inviter),
                'status'         => $inv->status,
                'expires_at'     => $inv->expires_at?->toIso8601String(),
                'seconds_left'   => $inv->expires_at ? max(0, now()->diffInSeconds($inv->expires_at, false)) : 0,
            ]);

        $outgoing = CohostInvitation::with(['invitee'])
            ->where('inviter_id', $user->id)
            ->where('status', 'pending')
            ->latest()
            ->get()
            ->map(fn($inv) => [
                'invitation_id'  => $inv->id,
                'live_stream_id' => $inv->live_stream_id,
                'invitee'        => $this->formatUser($inv->invitee),
                'status'         => $inv->status,
                'expires_at'     => $inv->expires_at?->toIso8601String(),
                'seconds_left'   => $inv->expires_at ? max(0, now()->diffInSeconds($inv->expires_at, false)) : 0,
            ]);

        return response()->json([
            'status' => true,
            'data'   => [
                'incoming' => $incoming,
                'outgoing' => $outgoing,
            ],
        ]);
    }

    /* ==================== 3. SESSION & RTC MANAGEMENT ==================== */

    public function status(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);

        $liveStreamId = $request->input('live_stream_id');
        $query = CohostSession::with(['hostA', 'hostB', 'participants.user'])
            ->whereIn('status', ['pending', 'active']);

        if ($liveStreamId) {
            $query->where('live_stream_id', (int) $liveStreamId);
        } else {
            $query->where(fn($q) => $q->where('host_a_id', $user->id)->orWhere('host_b_id', $user->id));
        }

        $session = $query->latest()->first();

        return response()->json([
            'status' => true,
            'active' => (bool) $session,
            'data'   => $session ? $this->formatSession($session) : null,
        ]);
    }

    public function showSession(Request $request, int $id): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);

        $session = CohostSession::with(['hostA', 'hostB', 'participants.user'])->findOrFail($id);

        return response()->json([
            'status' => true,
            'data'   => $this->formatSession($session),
        ]);
    }

    /**
     * Confirm RTC participant connection (triggers CohostParticipantJoined + CohostSessionStarted + VS animation).
     */
    public function confirmJoined(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);

        $request->validate(['session_id' => 'required|integer|exists:cohost_sessions,id']);
        $session = CohostSession::with(['participants'])->findOrFail((int) $request->session_id);

        $participant = CohostParticipant::where('cohost_session_id', $session->id)
            ->where('user_id', $user->id)
            ->first();

        if (!$participant) {
            return response()->json(['status' => false, 'message' => 'You are not a participant of this Co-host session.'], 403);
        }

        $wasAlreadyActive = $session->status === 'active' && $participant->connection_status === 'connected';

        DB::transaction(function () use ($session, $participant) {
            $participant->update([
                'connection_status' => 'connected',
                'joined_at'         => $participant->joined_at ?? now(),
                'left_at'           => null,
            ]);

            if ($session->status !== 'active') {
                $session->update([
                    'status'     => 'active',
                    'started_at' => $session->started_at ?? now(),
                ]);
            }
        });

        $sessionData = $this->formatSession($session->fresh());

        if (!$wasAlreadyActive) {
            $this->emitEvent(
                'CohostParticipantJoined',
                [
                    'session_id'        => $session->id,
                    'live_stream_id'    => $session->live_stream_id,
                    'joined_user_id'    => $user->id,
                    'trigger_vs_effect' => true,
                    'session'           => $sessionData,
                    'status'            => 'active',
                ],
                $session->live_stream_id,
                $session->id,
                [$session->host_a_id, $session->host_b_id],
                $user->id
            );

            $this->emitEvent(
                'CohostSessionStarted',
                [
                    'session_id'     => $session->id,
                    'live_stream_id' => $session->live_stream_id,
                    'session'        => $sessionData,
                    'status'         => 'active',
                ],
                $session->live_stream_id,
                $session->id,
                [$session->host_a_id, $session->host_b_id],
                $user->id
            );
        }

        return response()->json([
            'status' => true,
            'data'   => $sessionData,
        ]);
    }

    public function updateConnectionStatus(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);

        $request->validate([
            'session_id'        => 'required|integer|exists:cohost_sessions,id',
            'connection_status' => 'nullable|in:connecting,connected,reconnecting,disconnected',
            'is_muted'          => 'nullable|boolean',
            'is_camera_off'     => 'nullable|boolean',
        ]);

        $session = CohostSession::findOrFail((int) $request->session_id);
        $participant = CohostParticipant::where('cohost_session_id', $session->id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $updates = [];
        if ($request->filled('connection_status')) $updates['connection_status'] = $request->connection_status;
        if ($request->has('is_muted')) $updates['is_muted'] = $request->boolean('is_muted');
        if ($request->has('is_camera_off')) $updates['is_camera_off'] = $request->boolean('is_camera_off');
        if (!empty($updates)) $participant->update($updates);

        $this->emitEvent(
            'CohostConnectionUpdated',
            [
                'session_id'        => $session->id,
                'live_stream_id'    => $session->live_stream_id,
                'user_id'           => $user->id,
                'connection_status' => $participant->connection_status,
                'is_muted'          => (bool) $participant->is_muted,
                'is_camera_off'     => (bool) $participant->is_camera_off,
                'status'            => $session->status,
            ],
            $session->live_stream_id,
            $session->id,
            [$session->host_a_id, $session->host_b_id],
            $user->id
        );

        return response()->json(['status' => true, 'data' => $participant]);
    }

    public function rtcToken(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);

        $request->validate(['session_id' => 'required|integer|exists:cohost_sessions,id']);
        $session = CohostSession::with('liveStream')->findOrFail((int) $request->session_id);

        if ((int) $session->host_a_id !== (int) $user->id && (int) $session->host_b_id !== (int) $user->id) {
            return response()->json(['status' => false, 'message' => 'Unauthorized: not a member of this Co-host session.'], 403);
        }
        if ($session->status === 'ended' || !$session->liveStream) {
            return response()->json(['status' => false, 'message' => 'Co-host session has already ended.'], 422);
        }

        // Strict provider lock: always use session's resolved rtc_provider (never mix LiveKit and Agora)
        $creds = $this->rtcResolver->generateCredentials($session->liveStream, $user, $session->rtc_provider);

        return response()->json([
            'status' => true,
            'data'   => $creds,
        ]);
    }

    public function leave(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);

        $request->validate(['session_id' => 'required|integer|exists:cohost_sessions,id']);
        $session = CohostSession::findOrFail((int) $request->session_id);

        if ((int) $session->host_a_id !== (int) $user->id && (int) $session->host_b_id !== (int) $user->id) {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 403);
        }

        DB::transaction(function () use ($session, $user) {
            CohostParticipant::where('cohost_session_id', $session->id)
                ->where('user_id', $user->id)
                ->update(['connection_status' => 'left', 'left_at' => now()]);

            LiveParticipant::where('live_stream_id', $session->live_stream_id)
                ->where('user_id', $user->id)
                ->where('role', 'guest')
                ->update(['left_at' => now()]);

            $session->update([
                'status'   => 'ended',
                'ended_at' => now(),
                'ended_by' => $user->id,
            ]);
        });

        $this->emitEvent(
            'CohostParticipantLeft',
            [
                'session_id'     => $session->id,
                'live_stream_id' => $session->live_stream_id,
                'user_id'        => $user->id,
                'status'         => 'ended',
            ],
            $session->live_stream_id,
            $session->id,
            [$session->host_a_id, $session->host_b_id],
            $user->id
        );

        $this->emitEvent(
            'CohostSessionEnded',
            [
                'session_id'     => $session->id,
                'live_stream_id' => $session->live_stream_id,
                'ended_by'       => $user->id,
                'status'         => 'ended',
            ],
            $session->live_stream_id,
            $session->id,
            [$session->host_a_id, $session->host_b_id],
            $user->id
        );

        return response()->json(['status' => true, 'message' => 'Left Co-host session. Main live stream continues.']);
    }

    public function removeParticipant(Request $request): JsonResponse
    {
        $hostA = $this->resolveUser($request);
        if (!$hostA) return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);

        $request->validate([
            'session_id'     => 'required|integer|exists:cohost_sessions,id',
            'participant_id' => 'required|integer',
        ]);

        $session = CohostSession::findOrFail((int) $request->session_id);
        if ((int) $session->host_a_id !== (int) $hostA->id) {
            return response()->json(['status' => false, 'message' => 'Only the primary live host can remove a Co-host.'], 403);
        }

        $removedId = (int) $request->participant_id;
        DB::transaction(function () use ($session, $removedId, $hostA) {
            CohostParticipant::where('cohost_session_id', $session->id)
                ->where('user_id', $removedId)
                ->update(['connection_status' => 'removed', 'left_at' => now()]);

            LiveParticipant::where('live_stream_id', $session->live_stream_id)
                ->where('user_id', $removedId)
                ->where('role', 'guest')
                ->update(['left_at' => now()]);

            $session->update([
                'status'   => 'ended',
                'ended_at' => now(),
                'ended_by' => $hostA->id,
            ]);
        });

        $this->emitEvent(
            'CohostParticipantRemoved',
            [
                'session_id'      => $session->id,
                'live_stream_id'  => $session->live_stream_id,
                'removed_user_id' => $removedId,
                'removed_by'      => $hostA->id,
                'status'          => 'ended',
            ],
            $session->live_stream_id,
            $session->id,
            [$session->host_a_id, $removedId],
            $hostA->id
        );

        $this->emitEvent(
            'CohostSessionEnded',
            [
                'session_id'     => $session->id,
                'live_stream_id' => $session->live_stream_id,
                'ended_by'       => $hostA->id,
                'status'         => 'ended',
            ],
            $session->live_stream_id,
            $session->id,
            [$session->host_a_id, $removedId],
            $hostA->id
        );

        return response()->json(['status' => true, 'message' => 'Co-host removed.']);
    }

    public function end(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);

        $request->validate(['session_id' => 'required|integer|exists:cohost_sessions,id']);
        $session = CohostSession::findOrFail((int) $request->session_id);

        if ((int) $session->host_a_id !== (int) $user->id && (int) $session->host_b_id !== (int) $user->id) {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 403);
        }

        DB::transaction(function () use ($session, $user) {
            CohostParticipant::where('cohost_session_id', $session->id)
                ->whereNull('left_at')
                ->update(['connection_status' => 'left', 'left_at' => now()]);

            LiveParticipant::where('live_stream_id', $session->live_stream_id)
                ->where('user_id', $session->host_b_id)
                ->where('role', 'guest')
                ->update(['left_at' => now()]);

            $session->update([
                'status'   => 'ended',
                'ended_at' => now(),
                'ended_by' => $user->id,
            ]);
        });

        $this->emitEvent(
            'CohostSessionEnded',
            [
                'session_id'     => $session->id,
                'live_stream_id' => $session->live_stream_id,
                'ended_by'       => $user->id,
                'status'         => 'ended',
            ],
            $session->live_stream_id,
            $session->id,
            [$session->host_a_id, $session->host_b_id],
            $user->id
        );

        return response()->json(['status' => true, 'message' => 'Co-host session ended.']);
    }
}
