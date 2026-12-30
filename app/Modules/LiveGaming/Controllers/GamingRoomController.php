<?php

namespace App\Modules\LiveGaming\Controllers;

use App\Http\Controllers\Controller;
use App\Models\PlatformGame;
use App\Modules\LiveGaming\Models\LiveGameSession;
use App\Modules\LiveGaming\Services\GamingSessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GamingRoomController extends Controller
{
    public function __construct(
        protected GamingSessionService $sessionService
    ) {}

    public function availableGames(string $room): JsonResponse
    {
        $games = PlatformGame::where('is_master_active', true)
            ->where('is_enabled', true)
            ->where('show_in_live_room', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(function (PlatformGame $g) {
                $payload = $g->toApiPayload();
                $payload['supported_player_counts'] = $this->supportedCounts($g->slug);
                $payload['supported_modes'] = $this->supportedModes($g->slug);
                return $payload;
            });

        $activeSession = LiveGameSession::where('live_room_id', $room)
            ->whereIn('session_status', ['waiting', 'inviting', 'ready', 'starting', 'playing', 'paused'])
            ->latest('id')
            ->first();

        return response()->json([
            'success'        => true,
            'live_room_id'   => $room,
            'games'          => $games,
            'active_session' => $activeSession ? $this->sessionService->formatSessionPayload($activeSession) : null,
        ]);
    }

    public function selectGame(Request $request, string $room): JsonResponse
    {
        $data = $request->validate([
            'game_id'         => 'nullable|integer|exists:platform_games,id',
            'game_slug'       => 'nullable|string|max:64',
            'game_mode'       => 'nullable|string|max:32',
            'max_players'     => 'nullable|integer|min:2|max:12',
            'host_is_playing' => 'nullable|boolean',
        ]);

        $game = !empty($data['game_id'])
            ? PlatformGame::findOrFail($data['game_id'])
            : PlatformGame::where('slug', $data['game_slug'] ?? 'ludo-classic')->firstOrFail();

        $request->merge([
            'live_room_id' => $room,
            'game_id'      => $game->id,
            'game_type'    => $game->slug,
        ]);

        return app(GamingSessionController::class)->store($request);
    }

    private function supportedCounts(string $slug): array
    {
        return match (strtolower($slug)) {
            '8-ball-pool', 'master-chess', 'tic-tac-toe' => [2],
            'snakes-and-ladders' => [2, 3, 4, 5, 6],
            'tailwind-racing'    => [2, 4, 5, 10],
            default              => [2, 3, 4],
        };
    }

    private function supportedModes(string $slug): array
    {
        return match (strtolower($slug)) {
            'ludo-classic', 'ludo' => ['1v1', '2v2', '3p', '4p'],
            'carrom', 'carrom-board' => ['1v1', '2v2'],
            '8-ball-pool', 'master-chess', 'tic-tac-toe' => ['1v1'],
            'tailwind-racing' => ['multiplayer', '1v1'],
            default => ['1v1', 'multiplayer'],
        };
    }
}
