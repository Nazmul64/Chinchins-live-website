<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TicTacToe\TicTacToeGame;
use App\Models\TicTacToe\TicTacToeMatch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TicTacToeController extends Controller
{
    public function config(): JsonResponse
    {
        $config = TicTacToeGame::firstOrCreate(
            ['slug' => 'tic-tac-toe'],
            ['name' => 'Play Tic Tac Toe']
        );

        return response()->json([
            'status' => true,
            'data' => $config,
        ]);
    }

    public function startMatch(Request $request): JsonResponse
    {
        $data = $request->validate([
            'mode'             => 'nullable|in:classic,custom',
            'opponent_mode'    => 'nullable|in:1p,2p',
            'board_size'       => 'nullable|integer|min:3|max:7',
            'win_length'       => 'nullable|integer|min:3|max:7',
            'player1_name'     => 'nullable|string|max:64',
            'player2_name'     => 'nullable|string|max:64',
            'duration_seconds' => 'nullable|integer|min:30|max:600',
            'live_room_id'     => 'nullable|string|max:64',
        ]);

        $config = TicTacToeGame::where('slug', 'tic-tac-toe')->first();
        $boardSize = (int) ($data['board_size'] ?? ($config->default_board_size ?? 3));
        $winLength = min($boardSize, (int) ($data['win_length'] ?? ($config->default_win_length ?? 3)));

        $match = TicTacToeMatch::create([
            'match_code'       => 'TTT-' . strtoupper(Str::random(8)),
            'host_user_id'     => $request->user()?->id,
            'live_room_id'     => $data['live_room_id'] ?? null,
            'mode'             => $data['mode'] ?? 'classic',
            'opponent_mode'    => $data['opponent_mode'] ?? '1p',
            'board_size'       => $boardSize,
            'win_length'       => $winLength,
            'player1_name'     => $data['player1_name'] ?? 'Player 1',
            'player2_name'     => $data['player2_name'] ?? (($data['opponent_mode'] ?? '1p') === '2p' ? 'Player 2' : 'Computer'),
            'duration_seconds' => (int) ($data['duration_seconds'] ?? ($config->match_duration_seconds ?? 180)),
            'status'           => 'playing',
            'started_at'       => now(),
        ]);

        return response()->json([
            'status' => true,
            'data' => $match,
        ]);
    }

    public function finishMatch(Request $request, string $matchCode): JsonResponse
    {
        $match = TicTacToeMatch::where('match_code', $matchCode)->firstOrFail();

        $data = $request->validate([
            'player1_wins' => 'nullable|integer|min:0',
            'player2_wins' => 'nullable|integer|min:0',
            'draws'        => 'nullable|integer|min:0',
            'total_rounds' => 'nullable|integer|min:0',
            'winner_name'  => 'nullable|string|max:64',
        ]);

        $match->update([
            'player1_wins' => (int) ($data['player1_wins'] ?? 0),
            'player2_wins' => (int) ($data['player2_wins'] ?? 0),
            'draws'        => (int) ($data['draws'] ?? 0),
            'total_rounds' => (int) ($data['total_rounds'] ?? 0),
            'winner_name'  => $data['winner_name'] ?? 'Draw',
            'status'       => 'finished',
            'ended_at'     => now(),
        ]);

        return response()->json([
            'status' => true,
            'data' => $match,
        ]);
    }

    public function leaderboard(): JsonResponse
    {
        $recent = TicTacToeMatch::where('status', 'finished')
            ->orderByDesc('player1_wins')
            ->orderByDesc('ended_at')
            ->limit(25)
            ->get();

        return response()->json([
            'status' => true,
            'data' => $recent,
        ]);
    }
}
