<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Racing\RacingGame;
use App\Models\Racing\RacingMatch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RacingController extends Controller
{
    public function config(): JsonResponse
    {
        $config = RacingGame::firstOrCreate(
            ['slug' => 'tailwind-racing'],
            ['name' => 'Tail Wind Racing']
        );

        return response()->json([
            'status' => true,
            'data'   => $config,
        ]);
    }

    public function startMatch(Request $request): JsonResponse
    {
        $data = $request->validate([
            'track_key'    => 'nullable|string|max:40',
            'track_name'   => 'nullable|string|max:80',
            'laps'         => 'nullable|integer|min:1|max:5',
            'player_name'  => 'nullable|string|max:64',
            'live_room_id' => 'nullable|string|max:64',
        ]);

        $config = RacingGame::where('slug', 'tailwind-racing')->first();

        $match = RacingMatch::create([
            'match_code'   => 'RACE-' . strtoupper(Str::random(8)),
            'host_user_id' => $request->user()?->id,
            'live_room_id' => $data['live_room_id'] ?? null,
            'track_key'    => $data['track_key'] ?? ($config->default_track ?? 'storm_coast'),
            'track_name'   => $data['track_name'] ?? 'Storm Coast',
            'laps'         => (int) ($data['laps'] ?? ($config->default_laps ?? 3)),
            'player_name'  => $data['player_name'] ?? 'You',
            'status'       => 'racing',
            'started_at'   => now(),
        ]);

        return response()->json([
            'status' => true,
            'data'   => $match,
        ]);
    }

    public function finishMatch(Request $request, string $matchCode): JsonResponse
    {
        $match = RacingMatch::where('match_code', $matchCode)->firstOrFail();

        $data = $request->validate([
            'finish_position'  => 'required|integer|min:1|max:12',
            'race_time_ms'     => 'nullable|integer|min:0',
            'best_lap_ms'      => 'nullable|integer|min:0',
            'top_speed_kmh'    => 'nullable|integer|min:0',
            'turbos_collected' => 'nullable|integer|min:0',
            'cup_points'       => 'nullable|integer|min:0',
        ]);

        $match->update([
            'finish_position'  => (int) $data['finish_position'],
            'race_time_ms'     => (int) ($data['race_time_ms'] ?? 0),
            'best_lap_ms'      => (int) ($data['best_lap_ms'] ?? 0),
            'top_speed_kmh'    => (int) ($data['top_speed_kmh'] ?? 0),
            'turbos_collected' => (int) ($data['turbos_collected'] ?? 0),
            'cup_points'       => (int) ($data['cup_points'] ?? 0),
            'status'           => 'finished',
            'ended_at'         => now(),
        ]);

        return response()->json([
            'status' => true,
            'data'   => $match,
        ]);
    }

    public function leaderboard(): JsonResponse
    {
        $rows = RacingMatch::where('status', 'finished')
            ->orderBy('finish_position')
            ->orderBy('race_time_ms')
            ->limit(25)
            ->get();

        return response()->json([
            'status' => true,
            'data'   => $rows,
        ]);
    }
}
