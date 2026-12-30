<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ludo\LudoGame;
use App\Models\Ludo\LudoGameResult;
use App\Models\Ludo\LudoGameSetting;
use App\Models\Ludo\LudoMatch;
use App\Models\Ludo\LudoMove;
use App\Models\Ludo\LudoPlayer;
use App\Models\Ludo\LudoRoom;
use App\Models\PlatformGame;
use App\Services\Ludo\LudoGameService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LudoAdminController extends Controller
{
    public function __construct(protected LudoGameService $ludoService) {}

    public function index()
    {
        $game = $this->ludoService->getDefaultGame();
        $rules = $game->resolvedRules();

        $stats = [
            'total_games'       => LudoGame::count(),
            'total_rooms'       => LudoRoom::count(),
            'waiting_rooms'     => LudoRoom::where('status', 'waiting')->count(),
            'active_matches'    => LudoMatch::where('match_status', 'playing')->count(),
            'completed_matches' => LudoMatch::where('match_status', 'finished')->count(),
            'total_players'     => LudoPlayer::distinct('user_id')->count('user_id'),
            'active_players'    => LudoPlayer::where('connection_status', 'online')->whereIn('player_status', ['waiting', 'joined', 'ready', 'playing'])->count(),
            'total_spectators'  => \Illuminate\Support\Facades\Schema::hasTable('ludo_game_spectators') ? DB::table('ludo_game_spectators')->count() : 0,
            'total_gift_coins'  => (int) LudoMatch::sum('total_gifts_coins'),
            'daily_matches'     => LudoMatch::whereDate('created_at', today())->count(),
            'pending_reports'   => \Illuminate\Support\Facades\Schema::hasTable('ludo_game_reports') ? DB::table('ludo_game_reports')->where('status', 'pending')->count() : 0,
        ];

        $reports = \Illuminate\Support\Facades\Schema::hasTable('ludo_game_reports')
            ? DB::table('ludo_game_reports as rep')
                ->leftJoin('users as reporter', 'reporter.id', '=', 'rep.reporter_id')
                ->leftJoin('users as reported', 'reported.id', '=', 'rep.reported_user_id')
                ->select('rep.*', 'reporter.name as reporter_name', 'reported.name as reported_name')
                ->orderByDesc('rep.id')
                ->limit(15)
                ->get()
            : collect();

        $rooms = LudoRoom::with(['host', 'players.user', 'activeMatch.winner'])
            ->latest('id')
            ->limit(25)
            ->get();

        $recentMoves = LudoMove::with(['player.user', 'match.room'])
            ->latest('id')
            ->limit(25)
            ->get();

        $leaderboard = DB::table('ludo_game_results as r')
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
            ->limit(15)
            ->get();

        return view('admin.ludo.index', compact('game', 'rules', 'stats', 'rooms', 'recentMoves', 'leaderboard', 'reports'));
    }

    public function updateSettings(Request $request)
    {
        $game = $this->ludoService->getDefaultGame();

        $validated = $request->validate([
            'name'                 => 'required|string|max:120',
            'description'          => 'nullable|string|max:500',
            'status'               => 'required|in:active,disabled,maintenance',
            'min_players'          => 'required|integer|min:2|max:4',
            'max_players'          => 'required|integer|min:2|max:4|gte:min_players',
            'turn_timeout_seconds' => 'required|integer|min:10|max:120',
            'disconnect_timeout_s' => 'required|integer|min:15|max:300',
            'winner_xp'            => 'required|integer|min:0|max:5000',
            'participation_xp'     => 'required|integer|min:0|max:2000',
            'thumbnail_file'       => 'nullable|image|max:4096',
        ]);

        $thumbPath = $game->thumbnail;
        if ($request->hasFile('thumbnail_file')) {
            $file = $request->file('thumbnail_file');
            $fname = 'ludo_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('games/ludo'), $fname);
            $thumbPath = 'games/ludo/' . $fname;
        }

        $rulesPayload = [
            'min_players'           => (int) $validated['min_players'],
            'max_players'           => (int) $validated['max_players'],
            'enable_2p'             => $request->boolean('enable_2p', true),
            'enable_3p'             => $request->boolean('enable_3p', true),
            'enable_4p'             => $request->boolean('enable_4p', true),
            'enable_2v2'            => $request->boolean('enable_2v2', true),
            'extra_turn_on_6'       => $request->boolean('extra_turn_on_6'),
            'extra_turn_on_capture' => $request->boolean('extra_turn_on_capture'),
            'extra_turn_on_home'    => $request->boolean('extra_turn_on_home'),
            'exact_home_rule'       => $request->boolean('exact_home_rule'),
            'three_sixes_forfeit'   => $request->boolean('three_sixes_forfeit'),
            'safe_zones_enabled'    => $request->boolean('safe_zones_enabled'),
            'capture_enabled'       => $request->boolean('capture_enabled'),
            'auto_skip_enabled'     => $request->boolean('auto_skip_enabled', true),
            'reconnect_enabled'     => $request->boolean('reconnect_enabled', true),
            'gifts_enabled'         => $request->boolean('gifts_enabled', true),
            'chat_enabled'          => $request->boolean('chat_enabled', true),
            'turn_timeout_seconds'  => (int) $validated['turn_timeout_seconds'],
            'disconnect_timeout_s'  => (int) $validated['disconnect_timeout_s'],
            'winner_xp'             => (int) $validated['winner_xp'],
            'participation_xp'      => (int) $validated['participation_xp'],
        ];

        $showApp = $request->boolean('show_in_flutter_app');
        $showLive = $request->boolean('show_in_live_room');

        $game->update([
            'name'                => trim($validated['name']),
            'description'         => $validated['description'],
            'thumbnail'           => $thumbPath,
            'min_players'         => (int) $validated['min_players'],
            'max_players'         => (int) $validated['max_players'],
            'status'              => $validated['status'],
            'show_in_flutter_app' => $showApp,
            'show_in_live_room'   => $showLive,
            'settings'            => $rulesPayload,
        ]);

        foreach ($rulesPayload as $key => $val) {
            LudoGameSetting::updateOrCreate(
                ['game_id' => $game->id, 'setting_key' => $key],
                ['setting_value' => is_bool($val) ? ($val ? '1' : '0') : (string) $val, 'updated_at' => now()]
            );
        }

        // Keep PlatformGame ('ludo') visibility in sync
        PlatformGame::where('slug', 'ludo')->update([
            'is_master_active'  => $validated['status'] === 'active',
            'is_enabled'        => $showApp,
            'show_in_live_room' => $showLive,
            'thumbnail_url'     => $thumbPath ?: 'games/ludo/thumbnail.jpg',
        ]);

        return back()->with('success', 'Ludo Multiplayer settings, rules & independent visibility saved!');
    }

    public function closeRoom(int $id)
    {
        $room = LudoRoom::findOrFail($id);
        $room->update(['status' => 'closed', 'finished_at' => now()]);
        LudoMatch::where('room_id', $room->id)
            ->where('match_status', 'playing')
            ->update(['match_status' => 'aborted', 'finished_at' => now()]);

        return back()->with('success', "Room #{$room->room_code} has been closed.");
    }
}
