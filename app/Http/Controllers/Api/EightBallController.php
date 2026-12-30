<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EightBall\EightBallGame;
use App\Models\EightBall\EightBallMatch;
use App\Models\EightBall\EightBallShot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class EightBallController extends Controller
{
    // GET /api/8ball/config
    public function config(): JsonResponse
    {
        $game = EightBallGame::getDefault();
        return response()->json([
            'status' => true,
            'data'   => [
                'id'                        => $game->id,
                'name'                      => $game->name,
                'slug'                      => $game->slug,
                'thumbnail'                 => $game->thumbnail ? url('/' . ltrim($game->thumbnail, '/')) : null,
                'default_view_mode'         => $game->default_view_mode,
                'default_table_theme'       => $game->default_table_theme,
                'enable_practice'           => (bool) $game->enable_practice,
                'enable_vs_cpu'             => (bool) $game->enable_vs_cpu,
                'enable_2p_local'           => (bool) $game->enable_2p_local,
                'enable_online_multiplayer' => (bool) $game->enable_online_multiplayer,
                'show_in_flutter_app'       => (bool) $game->show_in_flutter_app,
                'show_in_live_room'         => (bool) $game->show_in_live_room,
                'status'                    => $game->status,
                'settings'                  => $game->settings ?? [],
            ],
        ]);
    }

    // POST /api/8ball/matches
    public function startMatch(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'mode'           => 'nullable|in:practice,vs_cpu,2p_local,live_room',
            'live_room_id'   => 'nullable|string|max:64',
            'player1_name'   => 'nullable|string|max:80',
            'player2_name'   => 'nullable|string|max:80',
            'player1_avatar' => 'nullable|string|max:255',
            'player2_avatar' => 'nullable|string|max:255',
            'table_theme'    => 'nullable|in:blue,black,green',
            'view_mode'      => 'nullable|in:3d,2d',
        ]);

        $user = $request->user();
        $match = EightBallMatch::create([
            'match_code'     => '8B-' . strtoupper(Str::random(6)),
            'mode'           => $validated['mode'] ?? 'practice',
            'live_room_id'   => $validated['live_room_id'] ?? null,
            'player1_id'     => $user?->id,
            'player1_name'   => $validated['player1_name'] ?? ($user?->display_name ?? $user?->name ?? 'Player 1'),
            'player2_name'   => $validated['player2_name'] ?? (($validated['mode'] ?? 'practice') === 'vs_cpu' ? 'Hazel (CPU)' : 'Player 2'),
            'player1_avatar' => $validated['player1_avatar'] ?? $user?->avatar_url,
            'player2_avatar' => $validated['player2_avatar'] ?? null,
            'table_theme'    => $validated['table_theme'] ?? 'blue',
            'view_mode'      => $validated['view_mode'] ?? '3d',
            'status'         => 'playing',
            'started_at'     => now(),
        ]);

        return response()->json(['status' => true, 'data' => $match], 201);
    }

    // POST /api/8ball/matches/{code}/shot
    public function recordShot(Request $request, string $code): JsonResponse
    {
        $match = EightBallMatch::where('match_code', $code)->firstOrFail();

        $validated = $request->validate([
            'player_slot'    => 'nullable|integer|in:1,2',
            'angle'          => 'nullable|numeric',
            'power'          => 'nullable|numeric|min:0|max:1',
            'spin_x'         => 'nullable|numeric|min:-1|max:1',
            'spin_y'         => 'nullable|numeric|min:-1|max:1',
            'potted_balls'   => 'nullable|array',
            'is_foul'        => 'nullable|boolean',
            'foul_reason'    => 'nullable|string|max:80',
            'player1_group'  => 'nullable|in:solids,stripes',
            'player2_group'  => 'nullable|in:solids,stripes',
            'potted_solids'  => 'nullable|integer|min:0|max:7',
            'potted_stripes' => 'nullable|integer|min:0|max:7',
        ]);

        $shotNumber = (int) $match->total_shots + 1;

        $shot = EightBallShot::create([
            'match_id'     => $match->id,
            'player_slot'  => (int) ($validated['player_slot'] ?? 1),
            'shot_number'  => $shotNumber,
            'angle'        => (float) ($validated['angle'] ?? 0),
            'power'        => (float) ($validated['power'] ?? 0.5),
            'spin_x'       => (float) ($validated['spin_x'] ?? 0),
            'spin_y'       => (float) ($validated['spin_y'] ?? 0),
            'potted_balls' => $validated['potted_balls'] ?? [],
            'is_foul'      => (bool) ($validated['is_foul'] ?? false),
            'foul_reason'  => $validated['foul_reason'] ?? null,
            'created_at'   => now(),
        ]);

        $match->total_shots = $shotNumber;
        if (!empty($validated['is_foul'])) {
            $match->fouls_count = (int) $match->fouls_count + 1;
        }
        if (isset($validated['player1_group'])) {
            $match->player1_group = $validated['player1_group'];
        }
        if (isset($validated['player2_group'])) {
            $match->player2_group = $validated['player2_group'];
        }
        if (isset($validated['potted_solids'])) {
            $match->potted_solids = (int) $validated['potted_solids'];
        }
        if (isset($validated['potted_stripes'])) {
            $match->potted_stripes = (int) $validated['potted_stripes'];
        }
        $match->save();

        return response()->json(['status' => true, 'data' => $shot]);
    }

    // POST /api/8ball/matches/{code}/finish
    public function finishMatch(Request $request, string $code): JsonResponse
    {
        $match = EightBallMatch::where('match_code', $code)->firstOrFail();

        $validated = $request->validate([
            'winner_slot'    => 'nullable|integer|in:1,2',
            'potted_solids'  => 'nullable|integer|min:0|max:7',
            'potted_stripes' => 'nullable|integer|min:0|max:7',
        ]);

        $duration = $match->started_at ? max(1, (int) $match->started_at->diffInSeconds(now())) : 0;
        $match->winner_slot = $validated['winner_slot'] ?? 1;
        $match->winner_user_id = $match->winner_slot === 1 ? $match->player1_id : $match->player2_id;
        if (isset($validated['potted_solids'])) {
            $match->potted_solids = (int) $validated['potted_solids'];
        }
        if (isset($validated['potted_stripes'])) {
            $match->potted_stripes = (int) $validated['potted_stripes'];
        }
        $match->duration_seconds = $duration;
        $match->status = 'finished';
        $match->finished_at = now();
        $match->save();

        return response()->json(['status' => true, 'data' => $match]);
    }

    // GET /api/8ball/history
    public function history(Request $request): JsonResponse
    {
        $matches = EightBallMatch::latest('id')->limit(25)->get();
        return response()->json(['status' => true, 'data' => $matches]);
    }
}
