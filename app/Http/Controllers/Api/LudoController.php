<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ludo\LudoGame;
use App\Models\Ludo\LudoGameResult;
use App\Models\Ludo\LudoMatch;
use App\Models\Ludo\LudoRoom;
use App\Services\Ludo\LudoGameService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LudoController extends Controller
{
    public function __construct(protected LudoGameService $ludoService) {}

    // GET /api/ludo/games
    public function games(Request $request): JsonResponse
    {
        $inLive = $request->boolean('in_live', false);
        $q = LudoGame::where('status', 'active');
        if ($inLive) {
            $q->where('show_in_live_room', true);
        } else {
            $q->where('show_in_flutter_app', true);
        }
        $games = $q->get();
        if ($games->isEmpty()) {
            $games = collect([$this->ludoService->getDefaultGame()]);
        }

        return response()->json([
            'status' => true,
            'data'   => $games->map(fn(LudoGame $g) => [
                'id'                  => $g->id,
                'name'                => $g->name,
                'slug'                => $g->slug,
                'thumbnail'           => $g->thumbnail ? url('/' . ltrim($g->thumbnail, '/')) : null,
                'description'         => $g->description,
                'min_players'         => $g->min_players,
                'max_players'         => $g->max_players,
                'status'              => $g->status,
                'show_in_flutter_app' => (bool) $g->show_in_flutter_app,
                'show_in_live_room'   => (bool) $g->show_in_live_room,
                'rules'               => $g->resolvedRules(),
            ])->values(),
        ]);
    }

    // GET /api/ludo/rules
    public function rules(): JsonResponse
    {
        $game = $this->ludoService->getDefaultGame();
        return response()->json([
            'status' => true,
            'data'   => $game->resolvedRules(),
        ]);
    }

    // POST /api/ludo/rooms
    public function createRoom(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }

        $validated = $request->validate([
            'game_id'            => 'nullable|integer',
            'live_room_id'       => 'nullable|string|max:64',
            'room_type'          => 'nullable|in:public,private,live_room,standalone',
            'game_mode'          => 'nullable|in:1v1,3p,4p,2v2',
            'max_players'        => 'nullable|integer|min:2|max:4',
            'turn_timer_seconds' => 'nullable|integer|min:10|max:60',
            'host_participates'  => 'nullable|boolean',
        ]);

        $room = $this->ludoService->createRoom($user, $validated);
        return response()->json([
            'status' => true,
            'data'   => $this->ludoService->buildRoomState($room),
        ], 201);
    }

    // GET /api/ludo/rooms
    public function listRooms(Request $request): JsonResponse
    {
        $q = LudoRoom::with(['host', 'players.user'])
            ->whereIn('status', ['waiting', 'playing'])
            ->latest('id');

        if ($request->filled('live_room_id')) {
            $q->where('live_room_id', (string) $request->input('live_room_id'));
        } elseif ($request->filled('room_code')) {
            $q->where('room_code', strtoupper(trim((string) $request->input('room_code'))));
        } else {
            $q->whereIn('room_type', ['public', 'live_room']);
        }

        $rooms = $q->limit(30)->get();
        return response()->json([
            'status' => true,
            'data'   => $rooms->map(fn(LudoRoom $r) => [
                'id'              => $r->id,
                'room_code'       => $r->room_code,
                'host_id'         => $r->host_id,
                'host_name'       => $r->host?->display_name ?? $r->host?->name ?? 'Host',
                'host_avatar'     => $r->host?->avatar_url,
                'live_room_id'    => $r->live_room_id,
                'room_type'       => $r->room_type,
                'game_mode'       => $r->game_mode ?: '4p',
                'max_players'     => $r->max_players,
                'current_players' => $r->players->count(),
                'status'          => $r->status,
                'created_at'      => optional($r->created_at)->toIso8601String(),
            ])->values(),
        ]);
    }

    // GET /api/ludo/rooms/{id}
    public function showRoom(int $id): JsonResponse
    {
        $room = LudoRoom::findOrFail($id);
        return response()->json([
            'status' => true,
            'data'   => $this->ludoService->buildRoomState($room),
        ]);
    }

    // POST /api/ludo/rooms/{id}/join
    public function joinRoom(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }

        $room = LudoRoom::findOrFail($id);
        try {
            $res = $this->ludoService->joinRoom($room, $user, $request->input('room_code'));
            return response()->json(['status' => true, 'data' => $res]);
        } catch (\Throwable $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    // POST /api/ludo/rooms/join-by-code
    public function joinByCode(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }
        $code = strtoupper(trim((string) $request->input('room_code', '')));
        $room = LudoRoom::where('room_code', $code)->first();
        if (!$room) {
            return response()->json(['status' => false, 'message' => 'Room not found for code ' . $code], 404);
        }
        try {
            $res = $this->ludoService->joinRoom($room, $user, $code);
            return response()->json(['status' => true, 'data' => $res]);
        } catch (\Throwable $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    // POST /api/ludo/rooms/{id}/leave
    public function leaveRoom(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }
        $room = LudoRoom::findOrFail($id);
        $state = $this->ludoService->leaveRoom($room, $user);
        return response()->json(['status' => true, 'data' => $state]);
    }

    // POST /api/ludo/rooms/{id}/ready
    public function ready(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }
        $room = LudoRoom::findOrFail($id);
        $state = $this->ludoService->setReady($room, $user, $request->boolean('is_ready', true));
        return response()->json(['status' => true, 'data' => $state]);
    }

    // POST /api/ludo/rooms/{id}/invite
    public function invite(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }
        $validated = $request->validate(['receiver_id' => 'required|integer|exists:users,id']);
        $room = LudoRoom::findOrFail($id);
        $invite = $this->ludoService->invitePlayer($room, $user, (int) $validated['receiver_id']);
        return response()->json(['status' => true, 'data' => $invite], 201);
    }

    // POST /api/ludo/rooms/{id}/start
    public function startMatch(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }
        $room = LudoRoom::findOrFail($id);
        try {
            $state = $this->ludoService->startMatch($room, $user);
            return response()->json(['status' => true, 'data' => $state]);
        } catch (\Throwable $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    // POST /api/ludo/rooms/{id}/close
    public function closeRoom(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }
        $room = LudoRoom::findOrFail($id);
        try {
            $state = $this->ludoService->closeRoom($room, $user);
            return response()->json(['status' => true, 'data' => $state]);
        } catch (\Throwable $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 403);
        }
    }

    // POST /api/ludo/rooms/{id}/reconnect
    public function reconnect(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }
        $room = LudoRoom::findOrFail($id);
        $state = $this->ludoService->reconnect($room, $user);
        return response()->json(['status' => true, 'data' => $state]);
    }

    // GET /api/ludo/rooms/{id}/state (and /api/v1/ludo/games/{id}/state)
    public function state(int $id): JsonResponse
    {
        $room = LudoRoom::findOrFail($id);
        $this->ludoService->checkAndAutoSkipExpiredTurn($room);
        return response()->json([
            'status' => true,
            'data'   => $this->ludoService->buildRoomState($room->fresh()),
        ]);
    }

    // POST /api/ludo/rooms/{id}/surrender (and /api/v1/ludo/games/{id}/surrender)
    public function surrender(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }
        $room = LudoRoom::findOrFail($id);
        try {
            $state = $this->ludoService->surrender($room, $user);
            return response()->json(['status' => true, 'data' => $state]);
        } catch (\Throwable $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    // POST /api/ludo/rooms/{id}/media
    public function updateMedia(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }
        $room = LudoRoom::findOrFail($id);
        $state = $this->ludoService->updateMediaState(
            $room,
            $user,
            $request->has('is_muted') ? $request->boolean('is_muted') : null,
            $request->has('is_camera_enabled') ? $request->boolean('is_camera_enabled') : null,
        );
        return response()->json(['status' => true, 'data' => $state]);
    }

    // POST /api/ludo/rooms/{id}/chat (and /api/v1/ludo/games/{id}/chat)
    public function sendChat(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }
        $validated = $request->validate([
            'message' => 'required|string|max:300',
            'type'    => 'nullable|in:chat,quick',
        ]);
        $room = LudoRoom::findOrFail($id);
        try {
            $msg = $this->ludoService->sendChatMessage($room, $user, $validated['message'], $validated['type'] ?? 'chat');
            return response()->json(['status' => true, 'data' => $msg]);
        } catch (\Throwable $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    // POST /api/ludo/rooms/{id}/gift (and /api/v1/ludo/games/{id}/gift)
    public function sendGift(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }
        $validated = $request->validate([
            'gift_id'     => 'required|integer',
            'receiver_id' => 'nullable|integer',
            'quantity'    => 'nullable|integer|min:1|max:999',
            'send_to_all' => 'nullable|boolean',
        ]);
        $room = LudoRoom::findOrFail($id);
        try {
            $event = $this->ludoService->sendGameGift(
                $room,
                $user,
                (int) $validated['gift_id'],
                isset($validated['receiver_id']) ? (int) $validated['receiver_id'] : null,
                (int) ($validated['quantity'] ?? 1),
                $request->boolean('send_to_all', false),
            );
            return response()->json(['status' => true, 'data' => $event]);
        } catch (\Throwable $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    // POST /api/ludo/rooms/{id}/report
    public function reportPlayer(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }
        $validated = $request->validate([
            'reported_user_id' => 'required|integer|exists:users,id',
            'reason'           => 'required|string|max:80',
            'details'          => 'nullable|string|max:500',
        ]);
        $room = LudoRoom::findOrFail($id);
        $reportId = $this->ludoService->reportPlayer(
            $room,
            $user,
            (int) $validated['reported_user_id'],
            $validated['reason'],
            $validated['details'] ?? null,
        );
        return response()->json(['status' => true, 'data' => ['report_id' => $reportId]], 201);
    }

    // POST /api/ludo/rooms/{id}/roll-dice
    public function rollDice(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }
        $room = LudoRoom::findOrFail($id);
        try {
            $res = $this->ludoService->rollDice($room, $user, $request->input('idempotency_key'));
            return response()->json(['status' => true, 'data' => $res]);
        } catch (\Throwable $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    // POST /api/ludo/rooms/{id}/move-token
    public function moveToken(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }
        $validated = $request->validate([
            'token_id'        => 'required|integer',
            'idempotency_key' => 'nullable|string|max:80',
        ]);
        $room = LudoRoom::findOrFail($id);
        try {
            $res = $this->ludoService->moveToken($room, $user, (int) $validated['token_id'], $validated['idempotency_key'] ?? null);
            return response()->json(['status' => true, 'data' => $res]);
        } catch (\Throwable $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    // GET /api/ludo/rooms/{id}/result
    public function result(int $id): JsonResponse
    {
        $room = LudoRoom::with(['activeMatch.results.user'])->findOrFail($id);
        $match = $room->activeMatch;
        return response()->json([
            'status' => true,
            'data'   => $match ? $match->results : [],
        ]);
    }

    // POST /api/ludo/rooms/{id}/rematch
    public function rematch(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }
        $room = LudoRoom::findOrFail($id);
        try {
            $state = $this->ludoService->startMatch($room, $user);
            return response()->json(['status' => true, 'data' => $state]);
        } catch (\Throwable $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    // GET /api/ludo/history
    public function history(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }

        $rows = LudoGameResult::with(['match.room'])
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        return response()->json(['status' => true, 'data' => $rows]);
    }

    // GET /api/ludo/history/{id}
    public function historyDetail(int $id): JsonResponse
    {
        $match = LudoMatch::with(['room', 'results.user', 'moves'])->findOrFail($id);
        return response()->json(['status' => true, 'data' => $match]);
    }

    // GET /api/ludo/leaderboard
    public function leaderboard(): JsonResponse
    {
        $leaders = DB::table('ludo_game_results as r')
            ->join('users as u', 'u.id', '=', 'r.user_id')
            ->select(
                'r.user_id',
                'u.name',
                DB::raw('COUNT(r.id) as total_matches'),
                DB::raw("SUM(CASE WHEN r.result_status = 'won' THEN 1 ELSE 0 END) as total_wins"),
                DB::raw('SUM(r.captured_tokens) as total_captures'),
                DB::raw('SUM(r.xp_awarded) as total_xp')
            )
            ->groupBy('r.user_id', 'u.name')
            ->orderByDesc('total_wins')
            ->orderByDesc('total_xp')
            ->limit(25)
            ->get();

        $userMap = \App\Models\User::whereIn('id', $leaders->pluck('user_id'))->get()->keyBy('id');
        $leaders = $leaders->map(function ($row) use ($userMap) {
            $row->avatar_url = $userMap[$row->user_id]?->avatar_url;
            return $row;
        });

        return response()->json(['status' => true, 'data' => $leaders]);
    }
}
