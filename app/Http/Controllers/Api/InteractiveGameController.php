<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MultiplayerGame\GameInvitation;
use App\Models\MultiplayerGame\GamePlayer;
use App\Models\MultiplayerGame\GameRoom;
use App\Models\MultiplayerGame\InteractiveGame;
use App\Services\MultiplayerGame\InteractiveGameService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InteractiveGameController extends Controller
{
    public function __construct(protected InteractiveGameService $service) {}

    public function games(Request $request): JsonResponse
    {
        $context = $request->input('context', 'app'); // app | video_live | voice_room
        $q = InteractiveGame::with('modes')->where('is_enabled', true);
        if ($context === 'video_live') $q->where('show_in_live_room', true);
        elseif ($context === 'voice_room') $q->where('show_in_voice_room', true);
        else $q->where('show_in_flutter_app', true);

        $games = $q->get();
        if ($games->isEmpty()) {
            $games = collect([$this->service->getCarromGame()->load('modes')]);
        }
        return response()->json(['status' => true, 'data' => $games]);
    }

    public function listRooms(Request $request): JsonResponse
    {
        $q = GameRoom::with(['host', 'players', 'spectators'])
            ->whereIn('status', ['waiting', 'playing', 'paused'])
            ->latest('id');

        if ($request->filled('context_room_id')) {
            $q->where('context_room_id', (string) $request->input('context_room_id'));
        }
        if ($request->filled('context_type')) {
            $q->where('context_type', (string) $request->input('context_type'));
        }

        $rooms = $q->limit(25)->get()->map(fn(GameRoom $r) => [
            'id'              => $r->id,
            'room_code'       => $r->room_code,
            'host_id'         => $r->host_id,
            'host_name'       => $r->host?->display_name ?? $r->host?->name ?? 'Host',
            'host_avatar'     => $r->host?->avatar_url,
            'context_type'    => $r->context_type,
            'context_room_id' => $r->context_room_id,
            'mode_key'        => $r->mode_key,
            'max_players'     => $r->max_players,
            'current_players' => $r->players->count(),
            'spectator_count' => $r->spectators->count(),
            'status'          => $r->status,
        ])->values();

        return response()->json(['status' => true, 'data' => $rooms]);
    }

    public function createRoom(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'game_slug'         => 'nullable|string|max:80',
            'mode_key'          => 'nullable|in:1v1,2v2',
            'context_type'      => 'nullable|in:video_live,voice_room,standalone',
            'context_room_id'   => 'nullable|string|max:64',
            'host_participates' => 'nullable|boolean',
        ]);

        $state = $this->service->createRoom($request->user(), $validated);
        return response()->json(['status' => true, 'data' => $state], 201);
    }

    public function state(int $id): JsonResponse
    {
        $room = GameRoom::findOrFail($id);
        return response()->json(['status' => true, 'data' => $this->service->buildRoomState($room)]);
    }

    public function join(Request $request, int $id): JsonResponse
    {
        $room = GameRoom::findOrFail($id);
        $res = $this->service->joinRoom($room, $request->user(), $request->boolean('as_spectator', false));
        return response()->json(['status' => true, 'data' => $res]);
    }

    public function joinByCode(Request $request): JsonResponse
    {
        $code = strtoupper(trim((string) $request->input('room_code', '')));
        $room = GameRoom::where('room_code', $code)->firstOrFail();
        $res = $this->service->joinRoom($room, $request->user(), $request->boolean('as_spectator', false));
        return response()->json(['status' => true, 'data' => $res]);
    }

    public function ready(Request $request, int $id): JsonResponse
    {
        $room = GameRoom::findOrFail($id);
        $player = GamePlayer::where('room_id', $room->id)->where('user_id', $request->user()->id)->firstOrFail();
        $ready = $request->boolean('is_ready', true);
        $player->update(['is_ready' => $ready, 'seat_status' => $ready ? 'ready' : 'occupied']);
        return response()->json(['status' => true, 'data' => $this->service->buildRoomState($room->fresh())]);
    }

    public function invite(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'receiver_id' => 'required|integer|exists:users,id',
            'seat_number' => 'nullable|integer|min:1|max:4',
        ]);
        $room = GameRoom::findOrFail($id);
        try {
            $inv = $this->service->invitePlayer($room, $request->user(), (int) $validated['receiver_id'], $validated['seat_number'] ?? null);
            return response()->json(['status' => true, 'data' => $inv], 201);
        } catch (\Throwable $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 429);
        }
    }

    public function respondInvite(Request $request, int $inviteId): JsonResponse
    {
        $inv = GameInvitation::where('id', $inviteId)->where('receiver_id', $request->user()->id)->firstOrFail();
        $action = $request->input('action', 'accept');
        if ($action === 'accept') {
            $inv->update(['status' => 'accepted']);
            $res = $this->service->joinRoom($inv->room, $request->user(), false);
            return response()->json(['status' => true, 'data' => $res]);
        }
        $inv->update(['status' => 'rejected']);
        return response()->json(['status' => true, 'message' => 'Invitation rejected']);
    }

    public function start(Request $request, int $id): JsonResponse
    {
        $room = GameRoom::findOrFail($id);
        try {
            $state = $this->service->startGame($room, $request->user());
            return response()->json(['status' => true, 'data' => $state]);
        } catch (\Throwable $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function shot(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'striker_x'       => 'required|numeric|min:200|max:800',
            'aim_x'           => 'required|numeric',
            'aim_y'           => 'required|numeric',
            'power'           => 'required|numeric|min:0.05|max:1.0',
            'idempotency_key' => 'nullable|string|max:80',
        ]);
        $room = GameRoom::findOrFail($id);
        try {
            $res = $this->service->submitShot($room, $request->user(), $validated);
            return response()->json(['status' => true, 'data' => $res]);
        } catch (\Throwable $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function pause(Request $request, int $id): JsonResponse
    {
        $room = GameRoom::findOrFail($id);
        try {
            return response()->json(['status' => true, 'data' => $this->service->pauseOrResume($room, $request->user(), true)]);
        } catch (\Throwable $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 403);
        }
    }

    public function resume(Request $request, int $id): JsonResponse
    {
        $room = GameRoom::findOrFail($id);
        try {
            return response()->json(['status' => true, 'data' => $this->service->pauseOrResume($room, $request->user(), false)]);
        } catch (\Throwable $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 403);
        }
    }

    public function removePlayer(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate(['user_id' => 'required|integer']);
        $room = GameRoom::findOrFail($id);
        try {
            return response()->json(['status' => true, 'data' => $this->service->removePlayer($room, $request->user(), (int) $validated['user_id'])]);
        } catch (\Throwable $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 403);
        }
    }

    public function close(Request $request, int $id): JsonResponse
    {
        $room = GameRoom::findOrFail($id);
        try {
            return response()->json(['status' => true, 'data' => $this->service->closeRoom($room, $request->user())]);
        } catch (\Throwable $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 403);
        }
    }

    public function rematch(Request $request, int $id): JsonResponse
    {
        $room = GameRoom::findOrFail($id);
        try {
            return response()->json(['status' => true, 'data' => $this->service->startGame($room, $request->user())]);
        } catch (\Throwable $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }
}
