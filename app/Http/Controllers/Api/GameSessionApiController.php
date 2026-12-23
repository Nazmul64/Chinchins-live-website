<?php

namespace App\Http\Controllers\Api;

use App\Events\GameSessionBroadcastEvent;
use App\Http\Controllers\Controller;
use App\Models\PlatformGame;
use App\Models\PlatformGameSession;
use App\Models\PlatformGameSessionParticipant;
use App\Models\PlatformGameXpLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class GameSessionApiController extends Controller
{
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

    protected function broadcastSafely(string $eventName, PlatformGameSession $session, array $payload = []): void
    {
        try {
            broadcast(new GameSessionBroadcastEvent(
                $eventName,
                $session->session_uid,
                $session->live_room_id,
                $payload
            ));
        } catch (\Throwable $e) {
            // Do not fail HTTP API if Reverb server is offline in local dev
        }
    }

    protected function formatSession(PlatformGameSession $session, ?User $viewer = null): array
    {
        $session->loadMissing(['game', 'host', 'participants.user']);
        $game = $session->game;

        $webviewUrl = null;
        if ($game && $viewer) {
            $webviewUrl = URL::temporarySignedRoute(
                'games.webview-launch',
                now()->addHours(2),
                [
                    'slug'        => $game->slug,
                    'uid'         => $viewer->id,
                    'session_uid' => $session->session_uid,
                    'free_play'   => $game->free_play_mode ? '1' : '0',
                ]
            );
        } elseif ($game) {
            $webviewUrl = $game->effective_launch_url;
        }

        return [
            'id'                   => $session->id,
            'session_uid'          => $session->session_uid,
            'game_id'              => $session->game_id,
            'live_room_id'         => $session->live_room_id,
            'host_id'              => $session->host_id,
            'host_name'            => $session->host?->display_name ?? $session->host?->name ?? 'Host',
            'host_avatar'          => $session->host?->avatar_url,
            'gameplay_mode'        => $session->gameplay_mode,
            'max_participants'     => $session->max_participants,
            'current_participants' => $session->participants->whereIn('status', ['joined', 'ready', 'playing'])->count(),
            'status'               => $session->status,
            'state_payload'        => $session->state_payload,
            'final_result'         => $session->final_result,
            'webview_url'          => $webviewUrl,
            'game'                 => $game ? $game->toApiPayload() : null,
            'participants'         => $session->participants->map(fn($p) => [
                'user_id'    => $p->user_id,
                'name'       => $p->user?->display_name ?? $p->user?->name ?? ('User #' . $p->user_id),
                'avatar_url' => $p->user?->avatar_url,
                'role'       => $p->role,
                'status'     => $p->status,
                'score'      => $p->score,
                'xp_awarded' => $p->xp_awarded,
                'is_winner'  => (bool) $p->is_winner,
            ])->values(),
            'started_at'           => $session->started_at?->toIso8601String(),
            'completed_at'         => $session->completed_at?->toIso8601String(),
            'expires_at'           => $session->expires_at?->toIso8601String(),
            'created_at'           => $session->created_at?->toIso8601String(),
        ];
    }

    /**
     * GET /api/live-rooms/{roomId}/games
     * Returns games enabled for Live Room + any active session in this room.
     */
    public function liveRoomGames(Request $request, string $roomId): JsonResponse
    {
        $user = $this->resolveUser($request);

        $games = PlatformGame::where('is_master_active', true)
            ->where('show_in_live_room', true)
            ->where('allow_host_start', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn($g) => $g->toApiPayload())
            ->values();

        // Auto-expire stale sessions
        PlatformGameSession::where('live_room_id', $roomId)
            ->whereIn('status', ['waiting', 'ready', 'running'])
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->update(['status' => 'expired']);

        $activeSession = PlatformGameSession::where('live_room_id', $roomId)
            ->whereIn('status', ['waiting', 'ready', 'running'])
            ->latest()
            ->first();

        return response()->json([
            'status'         => true,
            'room_id'        => $roomId,
            'count'          => $games->count(),
            'active_session' => $activeSession ? $this->formatSession($activeSession, $user) : null,
            'data'           => $games,
        ]);
    }

    /**
     * POST /api/live-rooms/{roomId}/games/start
     * Host launches a Live Room game session and broadcasts game.invitation.
     */
    public function startLiveRoomGame(Request $request, string $roomId): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);

        $validated = $request->validate([
            'game_id'       => 'required|integer|exists:platform_games,id',
            'gameplay_mode' => 'nullable|string|in:solo,one_to_one,multiplayer,shared_session',
        ]);

        $game = PlatformGame::where('id', $validated['game_id'])
            ->where('is_master_active', true)
            ->where('show_in_live_room', true)
            ->first();

        if (!$game) {
            return response()->json(['status' => false, 'message' => 'This game is not enabled for Live Rooms.'], 403);
        }

        $requestedMode = $validated['gameplay_mode'] ?? ($game->supported_modes[0] ?? 'shared_session');
        if (!in_array($requestedMode, $game->supported_modes, true)) {
            return response()->json([
                'status'          => false,
                'message'         => "Mode '{$requestedMode}' is not supported by {$game->name}.",
                'supported_modes' => $game->supported_modes,
            ], 422);
        }

        $session = DB::transaction(function () use ($user, $game, $roomId, $requestedMode) {
            // Prevent duplicate active sessions in the same live room
            PlatformGameSession::where('live_room_id', $roomId)
                ->whereIn('status', ['waiting', 'ready'])
                ->update(['status' => 'cancelled']);

            $session = PlatformGameSession::create([
                'session_uid'      => 'GMS_' . strtoupper(Str::random(12)),
                'game_id'          => $game->id,
                'live_room_id'     => $roomId,
                'host_id'          => $user->id,
                'gameplay_mode'    => $requestedMode,
                'max_participants' => max(1, (int) $game->max_participants),
                'status'           => $requestedMode === 'solo' ? 'running' : 'waiting',
                'started_at'       => $requestedMode === 'solo' ? now() : null,
                'expires_at'       => now()->addSeconds(max(60, (int) $game->session_duration_seconds + (int) $game->waiting_time_seconds)),
            ]);

            PlatformGameSessionParticipant::create([
                'session_id' => $session->id,
                'user_id'    => $user->id,
                'role'       => 'host',
                'status'     => $requestedMode === 'solo' ? 'playing' : 'ready',
                'joined_at'  => now(),
            ]);

            $game->increment('total_plays');

            return $session;
        });

        $formatted = $this->formatSession($session, $user);

        $this->broadcastSafely('game.session.created', $session, ['session' => $formatted]);
        $this->broadcastSafely('game.invitation', $session, [
            'session_uid'   => $session->session_uid,
            'game_id'       => $game->id,
            'game_name'     => $game->name,
            'thumbnail_url' => $formatted['game']['thumbnail_url'] ?? null,
            'gameplay_mode' => $session->gameplay_mode,
            'host_id'       => $user->id,
            'host_name'     => $user->display_name ?? $user->name ?? 'Host',
            'max_players'   => $session->max_participants,
            'free_play'     => (bool) $game->free_play_mode,
        ]);

        return response()->json(['status' => true, 'data' => $formatted], 201);
    }

    protected function findSession(string $sessionId): ?PlatformGameSession
    {
        return PlatformGameSession::where('session_uid', $sessionId)
            ->orWhere('id', is_numeric($sessionId) ? (int) $sessionId : 0)
            ->first();
    }

    /**
     * GET /api/game-sessions/{sessionId}
     */
    public function show(Request $request, string $sessionId): JsonResponse
    {
        $user = $this->resolveUser($request);
        $session = $this->findSession($sessionId);
        if (!$session) return response()->json(['status' => false, 'message' => 'Session not found'], 404);

        return response()->json(['status' => true, 'data' => $this->formatSession($session, $user)]);
    }

    /**
     * POST /api/game-sessions/{sessionId}/join
     */
    public function join(Request $request, string $sessionId): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);

        $session = $this->findSession($sessionId);
        if (!$session) return response()->json(['status' => false, 'message' => 'Session not found'], 404);

        if (in_array($session->status, ['completed', 'cancelled', 'expired'], true)) {
            return response()->json(['status' => false, 'message' => 'This game session has already ended.'], 422);
        }

        $role = $request->input('role', 'player') === 'spectator' ? 'spectator' : 'player';

        $existing = PlatformGameSessionParticipant::where('session_id', $session->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing) {
            // Reconnection support
            $existing->update(['status' => $session->status === 'running' ? 'playing' : 'ready', 'left_at' => null]);
        } else {
            if ($role === 'player') {
                $activePlayers = PlatformGameSessionParticipant::where('session_id', $session->id)
                    ->whereIn('role', ['host', 'player'])
                    ->whereIn('status', ['joined', 'ready', 'playing'])
                    ->count();
                if ($activePlayers >= $session->max_participants) {
                    $role = 'spectator';
                }
            }

            PlatformGameSessionParticipant::create([
                'session_id' => $session->id,
                'user_id'    => $user->id,
                'role'       => $role,
                'status'     => $session->status === 'running' ? 'playing' : 'joined',
                'joined_at'  => now(),
            ]);
        }

        $activePlayers = PlatformGameSessionParticipant::where('session_id', $session->id)
            ->whereIn('role', ['host', 'player'])
            ->whereIn('status', ['joined', 'ready', 'playing'])
            ->count();

        if ($session->status === 'waiting' && $activePlayers >= 2) {
            $session->update(['status' => 'ready']);
            $this->broadcastSafely('game.session.ready', $session, ['players_count' => $activePlayers]);
        }

        $formatted = $this->formatSession($session->fresh(), $user);
        $this->broadcastSafely('game.player.joined', $session, [
            'user_id' => $user->id,
            'name'    => $user->display_name ?? $user->name,
            'role'    => $role,
            'session' => $formatted,
        ]);

        return response()->json(['status' => true, 'role' => $role, 'data' => $formatted]);
    }

    /**
     * POST /api/game-sessions/{sessionId}/leave
     */
    public function leave(Request $request, string $sessionId): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);

        $session = $this->findSession($sessionId);
        if (!$session) return response()->json(['status' => false, 'message' => 'Session not found'], 404);

        PlatformGameSessionParticipant::where('session_id', $session->id)
            ->where('user_id', $user->id)
            ->update(['status' => 'left', 'left_at' => now()]);

        $this->broadcastSafely('game.player.left', $session, [
            'user_id' => $user->id,
            'name'    => $user->display_name ?? $user->name,
        ]);

        return response()->json(['status' => true, 'message' => 'Left game session']);
    }

    /**
     * POST /api/game-sessions/{sessionId}/start
     */
    public function start(Request $request, string $sessionId): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);

        $session = $this->findSession($sessionId);
        if (!$session) return response()->json(['status' => false, 'message' => 'Session not found'], 404);

        if ((int) $session->host_id !== (int) $user->id) {
            return response()->json(['status' => false, 'message' => 'Only the session host can start the game.'], 403);
        }

        $session->update(['status' => 'running', 'started_at' => now()]);
        PlatformGameSessionParticipant::where('session_id', $session->id)
            ->whereIn('status', ['joined', 'ready'])
            ->update(['status' => 'playing']);

        $formatted = $this->formatSession($session->fresh(), $user);
        $this->broadcastSafely('game.session.started', $session, ['session' => $formatted]);

        return response()->json(['status' => true, 'data' => $formatted]);
    }

    /**
     * POST /api/game-sessions/{sessionId}/state
     */
    public function updateState(Request $request, string $sessionId): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);

        $session = $this->findSession($sessionId);
        if (!$session || $session->status !== 'running') {
            return response()->json(['status' => false, 'message' => 'Session is not running'], 422);
        }

        $isParticipant = PlatformGameSessionParticipant::where('session_id', $session->id)
            ->where('user_id', $user->id)
            ->whereIn('role', ['host', 'player'])
            ->exists();

        if (!$isParticipant) {
            return response()->json(['status' => false, 'message' => 'Spectators cannot modify game state.'], 403);
        }

        $state = $request->input('state', []);
        $session->update(['state_payload' => is_array($state) ? $state : ['raw' => $state]]);

        $this->broadcastSafely('game.state.updated', $session, [
            'actor_id' => $user->id,
            'state'    => $session->state_payload,
        ]);

        return response()->json(['status' => true, 'state' => $session->state_payload]);
    }

    /**
     * POST /api/game-sessions/{sessionId}/complete
     * Completes session and awards validated Free-Play XP (zero coin wagering).
     */
    public function complete(Request $request, string $sessionId): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);

        $session = $this->findSession($sessionId);
        if (!$session) return response()->json(['status' => false, 'message' => 'Session not found'], 404);

        if ($session->status === 'completed') {
            return response()->json(['status' => true, 'data' => $this->formatSession($session, $user)]);
        }

        $winnerUserId = $request->input('winner_user_id');
        $summary      = $request->input('summary', 'Game session completed!');
        $scores       = (array) $request->input('scores', []);

        DB::transaction(function () use ($session, $winnerUserId, $summary, $scores) {
            $game = $session->game;
            $participants = $session->participants()->get();

            foreach ($participants as $p) {
                $pScore = isset($scores[$p->user_id]) ? (int) $scores[$p->user_id] : $p->score;
                $isWinner = $winnerUserId && ((int) $p->user_id === (int) $winnerUserId);
                $xpAwarded = 0;

                if ($game && $game->enable_xp) {
                    if (\App\Models\UserGameStat::awardXpSafely(
                        $p->user_id,
                        $game->id,
                        $session->id,
                        (int) $game->participation_xp,
                        'sess_part_' . $session->session_uid . '_' . $p->user_id,
                        'participation'
                    )) {
                        $xpAwarded += (int) $game->participation_xp;
                    }

                    if ($isWinner && \App\Models\UserGameStat::awardXpSafely(
                        $p->user_id,
                        $game->id,
                        $session->id,
                        (int) $game->winner_xp,
                        'sess_win_' . $session->session_uid . '_' . $p->user_id,
                        'winner',
                        'game_winner',
                        true
                    )) {
                        $xpAwarded += (int) $game->winner_xp;
                    }

                    if ($p->role === 'host' && \App\Models\UserGameStat::awardXpSafely(
                        $p->user_id,
                        $game->id,
                        $session->id,
                        (int) $game->host_xp,
                        'sess_host_' . $session->session_uid . '_' . $p->user_id,
                        'host',
                        'live_game_host',
                        false,
                        true
                    )) {
                        $xpAwarded += (int) $game->host_xp;
                    }
                }

                $p->update([
                    'score'      => $pScore,
                    'is_winner'  => $isWinner,
                    'xp_awarded' => $xpAwarded,
                ]);
            }

            $session->update([
                'status'       => 'completed',
                'completed_at' => now(),
                'final_result' => [
                    'summary'        => $summary,
                    'winner_user_id' => $winnerUserId ? (int) $winnerUserId : null,
                    'completed_at'   => now()->toIso8601String(),
                ],
            ]);
        });

        $formatted = $this->formatSession($session->fresh(), $user);
        $this->broadcastSafely('game.session.completed', $session, ['session' => $formatted]);
        $this->broadcastSafely('game.result.available', $session, [
            'final_result' => $formatted['final_result'],
            'participants' => $formatted['participants'],
        ]);

        return response()->json(['status' => true, 'data' => $formatted]);
    }

    /**
     * POST /api/game-sessions/{sessionId}/cancel
     */
    public function cancel(Request $request, string $sessionId): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);

        $session = $this->findSession($sessionId);
        if (!$session) return response()->json(['status' => false, 'message' => 'Session not found'], 404);

        if ((int) $session->host_id !== (int) $user->id) {
            return response()->json(['status' => false, 'message' => 'Only host can cancel session'], 403);
        }

        $session->update(['status' => 'cancelled', 'completed_at' => now()]);
        $this->broadcastSafely('game.session.cancelled', $session, ['cancelled_by' => $user->id]);

        return response()->json(['status' => true, 'message' => 'Session cancelled']);
    }

    /**
     * GET /api/game-sessions/{sessionId}/result
     */
    public function result(Request $request, string $sessionId): JsonResponse
    {
        $user = $this->resolveUser($request);
        $session = $this->findSession($sessionId);
        if (!$session) return response()->json(['status' => false, 'message' => 'Session not found'], 404);

        $formatted = $this->formatSession($session, $user);
        return response()->json([
            'status'       => true,
            'session_uid'  => $session->session_uid,
            'state'        => $session->status,
            'final_result' => $formatted['final_result'],
            'participants' => $formatted['participants'],
        ]);
    }
}
