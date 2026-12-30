<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Domino\DominoGame;
use App\Models\Domino\DominoMatch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DominoController extends Controller
{
    public function config(): JsonResponse
    {
        return response()->json(['status' => true, 'data' => DominoGame::getDefault()]);
    }

    public function startMatch(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'player_count' => 'nullable|integer|in:2,3,4',
            'goal_points'  => 'nullable|integer|in:100,150,200',
            'player1_name' => 'nullable|string|max:80',
        ]);

        $user = $request->user();
        $match = DominoMatch::create([
            'match_code'   => 'DOM-' . strtoupper(Str::random(6)),
            'player_count' => (int) ($validated['player_count'] ?? 2),
            'goal_points'  => (int) ($validated['goal_points'] ?? 100),
            'player1_id'   => $user?->id,
            'player1_name' => $validated['player1_name'] ?? ($user?->display_name ?? $user?->name ?? 'PLAYER 1'),
            'status'       => 'playing',
            'started_at'   => now(),
        ]);

        return response()->json(['status' => true, 'data' => $match], 201);
    }

    public function finishMatch(Request $request, string $code): JsonResponse
    {
        $match = DominoMatch::where('match_code', $code)->firstOrFail();
        $validated = $request->validate([
            'winner_name'   => 'nullable|string|max:80',
            'winner_slot'   => 'nullable|integer|in:1,2,3,4',
            'final_score'   => 'nullable|integer|min:0',
            'rounds_played' => 'nullable|integer|min:1',
        ]);

        $match->update([
            'winner_name'   => $validated['winner_name'] ?? 'PLAYER 1',
            'winner_slot'   => $validated['winner_slot'] ?? 1,
            'final_score'   => (int) ($validated['final_score'] ?? 0),
            'rounds_played' => (int) ($validated['rounds_played'] ?? 1),
            'status'        => 'finished',
            'finished_at'   => now(),
        ]);

        return response()->json(['status' => true, 'data' => $match]);
    }

    public function history(): JsonResponse
    {
        return response()->json(['status' => true, 'data' => DominoMatch::latest('id')->limit(25)->get()]);
    }
}
