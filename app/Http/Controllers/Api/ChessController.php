<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Chess\ChessGame;
use App\Models\Chess\ChessMatch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ChessController extends Controller
{
    public function config(): JsonResponse
    {
        return response()->json(['status' => true, 'data' => ChessGame::getDefault()]);
    }

    public function startMatch(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'mode'         => 'nullable|in:vs_cpu,vs_man,live_room',
            'difficulty'   => 'nullable|in:easy,medium,hard',
            'live_room_id' => 'nullable|string|max:64',
            'white_name'   => 'nullable|string|max:80',
            'black_name'   => 'nullable|string|max:80',
        ]);

        $user = $request->user();
        $match = ChessMatch::create([
            'match_code'    => 'CHS-' . strtoupper(Str::random(6)),
            'mode'          => $validated['mode'] ?? 'vs_cpu',
            'difficulty'    => $validated['difficulty'] ?? 'medium',
            'live_room_id'  => $validated['live_room_id'] ?? null,
            'white_user_id' => $user?->id,
            'white_name'    => $validated['white_name'] ?? ($user?->display_name ?? $user?->name ?? 'White'),
            'black_name'    => $validated['black_name'] ?? (($validated['mode'] ?? 'vs_cpu') === 'vs_cpu' ? 'CPU' : 'Black'),
            'status'        => 'playing',
            'started_at'    => now(),
        ]);

        return response()->json(['status' => true, 'data' => $match], 201);
    }

    public function finishMatch(Request $request, string $code): JsonResponse
    {
        $match = ChessMatch::where('match_code', $code)->firstOrFail();
        $validated = $request->validate([
            'winner_side'   => 'nullable|in:white,black,draw',
            'end_reason'    => 'nullable|string|max:40',
            'total_moves'   => 'nullable|integer|min:0',
            'white_seconds' => 'nullable|integer|min:0',
            'black_seconds' => 'nullable|integer|min:0',
            'score'         => 'nullable|integer|min:0',
        ]);

        $match->update([
            'winner_side'   => $validated['winner_side'] ?? 'white',
            'end_reason'    => $validated['end_reason'] ?? 'checkmate',
            'total_moves'   => (int) ($validated['total_moves'] ?? 0),
            'white_seconds' => (int) ($validated['white_seconds'] ?? 0),
            'black_seconds' => (int) ($validated['black_seconds'] ?? 0),
            'score'         => (int) ($validated['score'] ?? 0),
            'status'        => 'finished',
            'finished_at'   => now(),
        ]);

        return response()->json(['status' => true, 'data' => $match]);
    }

    public function history(): JsonResponse
    {
        return response()->json(['status' => true, 'data' => ChessMatch::latest('id')->limit(25)->get()]);
    }
}
