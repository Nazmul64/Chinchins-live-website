<?php

namespace App\Modules\LiveGaming\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\LiveGaming\Models\LiveGamePermission;
use App\Modules\LiveGaming\Models\LiveGamePlayer;
use App\Modules\LiveGaming\Models\LiveGameSession;
use App\Modules\LiveGaming\Services\GamingRtcService;
use App\Modules\LiveGaming\Services\GamingSessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GamingPlayerController extends Controller
{
    public function __construct(
        protected GamingSessionService $sessionService,
        protected GamingRtcService $rtcService
    ) {}

    public function players(int $id): JsonResponse
    {
        $session = LiveGameSession::with('players.user')->findOrFail($id);
        $list = $session->players
            ->whereNotIn('player_status', ['left', 'kicked'])
            ->values()
            ->map(fn (LiveGamePlayer $p) => $p->toPlayerPayload());

        return response()->json(['success' => true, 'data' => $list]);
    }

    public function join(Request $request, int $id): JsonResponse
    {
        $session = LiveGameSession::findOrFail($id);
        $user = $request->user();
        $role = (int) $session->host_id === (int) $user->id ? 'host' : 'guest_player';

        $player = $this->sessionService->assignSeat($session, $user->id, $role, $request->input('seat_number'));
        $rtc = $this->rtcService->generateTokenForUser($session, $user);

        $this->sessionService->recordAndBroadcast($session, 'gaming.player_joined', [
            'player' => $player->toPlayerPayload(),
        ], $user->id);

        return response()->json([
            'success' => true,
            'data'    => $this->sessionService->formatSessionPayload($session),
            'rtc'     => $rtc,
        ]);
    }

    public function leave(Request $request, int $id): JsonResponse
    {
        $session = LiveGameSession::findOrFail($id);
        $user = $request->user();

        LiveGamePlayer::where('session_id', $session->id)
            ->where('user_id', $user->id)
            ->update(['player_status' => 'left', 'is_connected' => false, 'left_at' => now()]);

        LiveGamePermission::where('session_id', $session->id)
            ->where('user_id', $user->id)
            ->update(['can_play' => false, 'can_speak' => false, 'can_publish_video' => false]);

        $this->sessionService->syncPlayerCount($session);
        $this->sessionService->recordAndBroadcast($session, 'gaming.player_left', ['user_id' => $user->id], $user->id);

        return response()->json(['success' => true, 'data' => $this->sessionService->formatSessionPayload($session)]);
    }

    public function ready(Request $request, int $id): JsonResponse
    {
        $session = LiveGameSession::findOrFail($id);
        $user = $request->user();
        $isReady = $request->boolean('is_ready', true);

        LiveGamePlayer::where('session_id', $session->id)
            ->where('user_id', $user->id)
            ->update(['is_ready' => $isReady, 'player_status' => $isReady ? 'ready' : 'joined']);

        $this->sessionService->recordAndBroadcast($session, 'gaming.player_ready', [
            'user_id'  => $user->id,
            'is_ready' => $isReady,
        ], $user->id);

        return response()->json(['success' => true, 'data' => $this->sessionService->formatSessionPayload($session)]);
    }

    public function mute(Request $request, int $id): JsonResponse
    {
        $session = LiveGameSession::findOrFail($id);
        $actor = $request->user();
        $targetUserId = (int) $request->input('user_id', $actor->id);
        $muted = $request->boolean('is_muted', true);

        // Only the user themselves or the Host can mute/unmute
        if ($targetUserId !== (int) $actor->id && (int) $session->host_id !== (int) $actor->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized mute action.'], 403);
        }

        LiveGamePlayer::where('session_id', $session->id)
            ->where('user_id', $targetUserId)
            ->update(['is_muted' => $muted]);

        if ((int) $session->host_id === (int) $actor->id && $targetUserId !== (int) $actor->id) {
            LiveGamePermission::where('session_id', $session->id)
                ->where('user_id', $targetUserId)
                ->update(['can_speak' => !$muted]);
        }

        $this->sessionService->recordAndBroadcast($session, $muted ? 'voice.player_muted' : 'voice.player_unmuted', [
            'user_id'  => $targetUserId,
            'is_muted' => $muted,
        ], $actor->id);

        return response()->json(['success' => true, 'data' => $this->sessionService->formatSessionPayload($session)]);
    }

    public function updatePermission(Request $request, int $id): JsonResponse
    {
        $session = LiveGameSession::findOrFail($id);
        if ((int) $session->host_id !== (int) $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Only the host can update permissions.'], 403);
        }

        $data = $request->validate([
            'user_id'           => 'required|integer|exists:users,id',
            'can_play'          => 'nullable|boolean',
            'can_speak'         => 'nullable|boolean',
            'can_publish_video' => 'nullable|boolean',
            'can_chat'          => 'nullable|boolean',
        ]);

        $perm = LiveGamePermission::updateOrCreate(
            ['session_id' => $session->id, 'user_id' => $data['user_id']],
            array_filter($data, fn ($v, $k) => $k !== 'user_id' && $v !== null, ARRAY_FILTER_USE_BOTH)
        );

        $this->sessionService->recordAndBroadcast($session, 'voice.permission_updated', [
            'user_id'     => $data['user_id'],
            'permissions' => $perm->toArray(),
        ], $request->user()->id);

        return response()->json(['success' => true, 'data' => $perm]);
    }

    public function reconnect(Request $request, int $id): JsonResponse
    {
        $session = LiveGameSession::findOrFail($id);
        $user = $request->user();

        LiveGamePlayer::where('session_id', $session->id)
            ->where('user_id', $user->id)
            ->update(['is_connected' => true, 'player_status' => $session->session_status === 'playing' ? 'playing' : 'joined']);

        $rtc = $this->rtcService->generateTokenForUser($session, $user);

        $this->sessionService->recordAndBroadcast($session, 'gaming.player_reconnected', [
            'user_id' => $user->id,
        ], $user->id);

        return response()->json([
            'success' => true,
            'data'    => $this->sessionService->formatSessionPayload($session),
            'rtc'     => $rtc,
        ]);
    }
}
