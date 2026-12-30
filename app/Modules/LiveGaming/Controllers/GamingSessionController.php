<?php

namespace App\Modules\LiveGaming\Controllers;

use App\Http\Controllers\Controller;
use App\Models\PlatformGame;
use App\Modules\LiveGaming\Models\LiveGamePermission;
use App\Modules\LiveGaming\Models\LiveGameResult;
use App\Modules\LiveGaming\Models\LiveGameSession;
use App\Modules\LiveGaming\Services\GamingRtcService;
use App\Modules\LiveGaming\Services\GamingSessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class GamingSessionController extends Controller
{
    public function __construct(
        protected GamingSessionService $sessionService,
        protected GamingRtcService $rtcService
    ) {}

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'live_room_id'    => 'required|string|max:64',
            'game_id'         => 'nullable|integer|exists:platform_games,id',
            'game_type'       => 'nullable|string|max:64',
            'game_mode'       => 'nullable|string|max:32',
            'max_players'     => 'nullable|integer|min:2|max:12',
            'host_is_playing' => 'nullable|boolean',
        ]);

        $game = !empty($data['game_id'])
            ? PlatformGame::find($data['game_id'])
            : PlatformGame::where('slug', $data['game_type'] ?? 'ludo-classic')->first();

        $rtc = $this->rtcService->resolveRoomProvider($data['live_room_id']);
        $hostIsPlaying = array_key_exists('host_is_playing', $data) ? (bool) $data['host_is_playing'] : true;

        // Close any stale waiting sessions in the same room
        LiveGameSession::where('live_room_id', $data['live_room_id'])
            ->whereIn('session_status', ['waiting', 'inviting', 'ready'])
            ->update(['session_status' => 'cancelled', 'finished_at' => now()]);

        $session = LiveGameSession::create([
            'session_uid'     => 'LG-' . strtoupper(Str::random(10)),
            'live_room_id'    => $data['live_room_id'],
            'game_id'         => $game?->id,
            'game_type'       => $game?->slug ?? ($data['game_type'] ?? 'ludo-classic'),
            'game_mode'       => $data['game_mode'] ?? 'multiplayer',
            'session_status'  => 'waiting',
            'host_id'         => $user->id,
            'host_is_playing' => $hostIsPlaying,
            'max_players'     => (int) ($data['max_players'] ?? 4),
            'current_players' => 0,
            'rtc_provider'    => $rtc['provider'],
            'rtc_room_name'   => $rtc['room_name'],
        ]);

        // Host always has full voice/video/invite permissions; only occupies a seat if host_is_playing = true
        LiveGamePermission::updateOrCreate(
            ['session_id' => $session->id, 'user_id' => $user->id],
            [
                'can_play'          => $hostIsPlaying,
                'can_speak'         => true,
                'can_publish_video' => true,
                'can_send_gift'     => true,
                'can_chat'          => true,
                'can_invite'        => true,
            ]
        );

        if ($hostIsPlaying) {
            $this->sessionService->assignSeat($session, $user->id, 'host', 1);
        }

        $payload = $this->sessionService->formatSessionPayload($session);
        $this->sessionService->recordAndBroadcast($session, 'gaming.room_created', $payload, $user->id);

        return response()->json(['success' => true, 'data' => $payload], 201);
    }

    public function show(int $id): JsonResponse
    {
        $session = LiveGameSession::findOrFail($id);
        return response()->json([
            'success' => true,
            'data'    => $this->sessionService->formatSessionPayload($session),
        ]);
    }

    public function start(Request $request, int $id): JsonResponse
    {
        $session = LiveGameSession::findOrFail($id);
        if ((int) $session->host_id !== (int) $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Only the host can start the game.'], 403);
        }

        $session->update([
            'session_status' => 'playing',
            'started_at'     => now(),
        ]);
        $session->players()->whereNotIn('player_status', ['left', 'kicked'])->update(['player_status' => 'playing']);

        $payload = $this->sessionService->formatSessionPayload($session);
        $this->sessionService->recordAndBroadcast($session, 'gaming.game_started', $payload, $request->user()->id);

        return response()->json(['success' => true, 'data' => $payload]);
    }

    public function pause(Request $request, int $id): JsonResponse
    {
        $session = LiveGameSession::findOrFail($id);
        if ((int) $session->host_id !== (int) $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Only the host can pause the game.'], 403);
        }

        $session->update(['session_status' => 'paused']);
        $payload = $this->sessionService->formatSessionPayload($session);
        $this->sessionService->recordAndBroadcast($session, 'gaming.game_paused', $payload, $request->user()->id);

        return response()->json(['success' => true, 'data' => $payload]);
    }

    public function resume(Request $request, int $id): JsonResponse
    {
        $session = LiveGameSession::findOrFail($id);
        if ((int) $session->host_id !== (int) $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Only the host can resume the game.'], 403);
        }

        $session->update(['session_status' => 'playing']);
        $payload = $this->sessionService->formatSessionPayload($session);
        $this->sessionService->recordAndBroadcast($session, 'gaming.game_resumed', $payload, $request->user()->id);

        return response()->json(['success' => true, 'data' => $payload]);
    }

    public function end(Request $request, int $id): JsonResponse
    {
        $session = LiveGameSession::findOrFail($id);
        if ((int) $session->host_id !== (int) $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Only the host can end the game.'], 403);
        }

        $data = $request->validate([
            'winner_user_id' => 'nullable|integer',
            'winner_name'    => 'nullable|string|max:80',
            'rankings'       => 'nullable|array',
        ]);

        $duration = $session->started_at ? (int) now()->diffInSeconds($session->started_at) : 0;

        $session->update([
            'session_status' => 'finished',
            'finished_at'    => now(),
        ]);

        $result = LiveGameResult::updateOrCreate(
            ['session_id' => $session->id],
            [
                'winner_user_id'   => $data['winner_user_id'] ?? null,
                'winner_name'      => $data['winner_name'] ?? null,
                'rankings_json'    => $data['rankings'] ?? [],
                'duration_seconds' => $duration,
            ]
        );

        $payload = $this->sessionService->formatSessionPayload($session);
        $this->sessionService->recordAndBroadcast($session, 'gaming.game_finished', $payload, $request->user()->id);

        return response()->json(['success' => true, 'data' => $payload, 'result' => $result]);
    }

    public function result(int $id): JsonResponse
    {
        $session = LiveGameSession::with(['result', 'players.user'])->findOrFail($id);
        return response()->json([
            'success' => true,
            'data'    => [
                'session_id' => $session->id,
                'status'     => $session->session_status,
                'result'     => $session->result,
                'players'    => $session->players->map->toPlayerPayload(),
            ],
        ]);
    }

    public function rtcToken(Request $request, int $id): JsonResponse
    {
        $session = LiveGameSession::findOrFail($id);
        $tokenPayload = $this->rtcService->generateTokenForUser($session, $request->user());

        return response()->json([
            'success' => true,
            'data'    => $tokenPayload,
        ]);
    }
}
