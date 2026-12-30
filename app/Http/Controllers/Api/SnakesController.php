<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Snakes\SnakesGame;
use App\Models\Snakes\SnakesMatch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SnakesController extends Controller
{
    public function config(): JsonResponse
    {
        return response()->json(['status' => true, 'data' => SnakesGame::getDefault()]);
    }

    public function startMatch(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'theme_mode'    => 'nullable|in:snakes,chutes',
            'opponent_mode' => 'nullable|in:vs_cpu,vs_man,live_room',
            'player_count'  => 'nullable|integer|min:2|max:6',
            'live_room_id'  => 'nullable|string|max:64',
        ]);

        $user = $request->user();
        $match = SnakesMatch::create([
            'match_code'    => 'SNK-' . strtoupper(Str::random(6)),
            'theme_mode'    => $validated['theme_mode'] ?? 'snakes',
            'opponent_mode' => $validated['opponent_mode'] ?? 'vs_cpu',
            'player_count'  => (int) ($validated['player_count'] ?? 2),
            'live_room_id'  => $validated['live_room_id'] ?? null,
            'host_user_id'  => $user?->id,
            'status'        => 'playing',
            'started_at'    => now(),
        ]);

        return response()->json(['status' => true, 'data' => $match], 201);
    }

    public function finishMatch(Request $request, string $code): JsonResponse
    {
        $match = SnakesMatch::where('match_code', $code)->firstOrFail();
        $validated = $request->validate([
            'winner_name'     => 'nullable|string|max:80',
            'winner_slot'     => 'nullable|integer|min:1|max:6',
            'total_rolls'     => 'nullable|integer|min:0',
            'ladders_climbed' => 'nullable|integer|min:0',
            'snakes_bitten'   => 'nullable|integer|min:0',
        ]);

        $match->update([
            'winner_name'     => $validated['winner_name'] ?? 'Player 1',
            'winner_slot'     => $validated['winner_slot'] ?? 1,
            'total_rolls'     => (int) ($validated['total_rolls'] ?? 0),
            'ladders_climbed' => (int) ($validated['ladders_climbed'] ?? 0),
            'snakes_bitten'   => (int) ($validated['snakes_bitten'] ?? 0),
            'status'          => 'finished',
            'finished_at'     => now(),
        ]);

        return response()->json(['status' => true, 'data' => $match]);
    }

    public function history(): JsonResponse
    {
        return response()->json(['status' => true, 'data' => SnakesMatch::latest('id')->limit(25)->get()]);
    }
}
