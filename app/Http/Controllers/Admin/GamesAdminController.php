<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlatformGame;
use App\Models\PlatformGameRound;
use App\Models\PlatformGameSession;
use App\Models\PlatformGameSessionParticipant;
use App\Models\PlatformGameXpLog;
use Illuminate\Http\Request;

class GamesAdminController extends Controller
{
    public function index(Request $request)
    {
        // Ensure Ludo Classic is always registered in Games Center
        PlatformGame::firstOrCreate(
            ['slug' => 'ludo'],
            [
                'name'                     => 'Ludo Classic',
                'category'                 => 'dice',
                'icon_emoji'               => '🎲',
                'accent_color'             => '#e52629',
                'thumbnail_url'            => 'games/ludo/thumbnail.jpg',
                'launch_url'               => '/ludo',
                'description'              => 'Classic 4-player wooden board Ludo with 3D dice roll, sound effects, safe star zones, token capture, and AI / Pass & Play modes.',
                'min_bet_coins'            => 10,
                'max_bet_coins'            => 5000,
                'rtp_percent'              => 96.00,
                'is_enabled'               => true,
                'is_master_active'         => true,
                'show_in_live_room'        => true,
                'is_featured'              => true,
                'supports_solo'            => true,
                'supports_1v1'             => true,
                'supports_multiplayer'     => true,
                'supports_spectator'       => true,
                'supports_shared_session'  => true,
                'max_participants'         => 4,
                'allow_host_start'         => true,
                'allow_viewers_join'       => true,
                'allow_host_participate'   => true,
                'waiting_time_seconds'     => 30,
                'session_duration_seconds' => 600,
                'reconnection_support'     => true,
                'free_play_mode'           => true,
                'disable_coin_wagering'    => false,
                'enable_xp'                => true,
                'winner_xp'                => 100,
                'participation_xp'         => 25,
                'host_xp'                  => 50,
                'leaderboard_eligible'     => true,
                'sort_order'               => 1,
            ]
        );

        // Ensure Carrom Board is always registered in Games Center
        PlatformGame::firstOrCreate(
            ['slug' => 'carrom'],
            [
                'name'                     => 'Carrom Board',
                'category'                 => 'dice',
                'icon_emoji'               => '🎯',
                'accent_color'             => '#f5b830',
                'thumbnail_url'            => 'games/carrom/thumbnail.svg',
                'launch_url'               => '/carrom',
                'description'              => '3D-style wooden Carrom Board game with realistic physics, striker aim & power, red queen cover rules, and smart Computer AI.',
                'min_bet_coins'            => 10,
                'max_bet_coins'            => 5000,
                'rtp_percent'              => 96.00,
                'is_enabled'               => true,
                'is_master_active'         => true,
                'show_in_live_room'        => true,
                'is_featured'              => true,
                'supports_solo'            => true,
                'supports_1v1'             => true,
                'supports_multiplayer'     => false,
                'supports_spectator'       => true,
                'supports_shared_session'  => true,
                'max_participants'         => 2,
                'allow_host_start'         => true,
                'allow_viewers_join'       => true,
                'allow_host_participate'   => true,
                'waiting_time_seconds'     => 20,
                'session_duration_seconds' => 600,
                'reconnection_support'     => true,
                'free_play_mode'           => true,
                'disable_coin_wagering'    => false,
                'enable_xp'                => true,
                'winner_xp'                => 100,
                'participation_xp'         => 25,
                'host_xp'                  => 50,
                'leaderboard_eligible'     => true,
                'sort_order'               => 2,
            ]
        );

        $category = $request->input('category', 'all');
        $search = trim((string) $request->input('search', ''));

        $query = PlatformGame::orderBy('sort_order')->orderBy('id');
        if ($category !== 'all') {
            $query->where('category', $category);
        }
        if ($search !== '') {
            $query->where(fn($q) => $q->where('name', 'LIKE', "%{$search}%")->orWhere('slug', 'LIKE', "%{$search}%"));
        }

        $games = $query->get();
        $totalBets = (int) PlatformGame::sum('total_bet_coins');
        $totalWins = (int) PlatformGame::sum('total_win_coins');
        $stats = [
            'total_games'       => PlatformGame::count(),
            'master_active'     => PlatformGame::where('is_master_active', true)->count(),
            'active_games'      => PlatformGame::where('is_master_active', true)->where('is_enabled', true)->count(),
            'live_games'        => PlatformGame::where('is_master_active', true)->where('show_in_live_room', true)->count(),
            'total_sessions'    => PlatformGameSession::count(),
            'host_sessions'     => PlatformGameSession::whereNotNull('live_room_id')->count(),
            'total_players'     => PlatformGameSessionParticipant::distinct('user_id')->count('user_id'),
            'total_xp_awarded'  => (int) PlatformGameXpLog::sum('xp_amount'),
            'total_bets'        => $totalBets,
            'total_payouts'     => $totalWins,
            'net_profit'        => $totalBets - $totalWins,
        ];

        $topGames = PlatformGame::orderByDesc('total_plays')->limit(5)->get();
        $topPlayers = \App\Models\UserGameStat::with('user')->orderByDesc('total_xp')->limit(10)->get();
        $recentSessions = PlatformGameSession::with(['game', 'host'])->withCount('participants')->latest()->limit(15)->get();
        $recentRounds = PlatformGameRound::with(['user', 'game'])->latest()->limit(15)->get();

        return view('admin.games.index', compact(
            'games', 'stats', 'category', 'search', 'topGames', 'topPlayers', 'recentSessions', 'recentRounds'
        ));
    }

    public function bulkVisibility(Request $request)
    {
        $masterIds = array_map('intval', (array) $request->input('master_ids', []));
        $activeIds = array_map('intval', (array) $request->input('active_ids', []));
        $liveIds   = array_map('intval', (array) $request->input('live_ids', []));

        // Keep Master Status, Show in Flutter App, and Show in Live Room 100% independent
        PlatformGame::query()->update([
            'is_master_active'  => false,
            'is_enabled'        => false,
            'show_in_live_room' => false,
        ]);

        if (!empty($masterIds)) {
            PlatformGame::whereIn('id', $masterIds)->update(['is_master_active' => true]);
        }
        if (!empty($activeIds)) {
            PlatformGame::whereIn('id', $activeIds)->update(['is_enabled' => true]);
        }
        if (!empty($liveIds)) {
            PlatformGame::whereIn('id', $liveIds)->update(['show_in_live_room' => true]);
        }

        return back()->with('success', 'Master Status, Flutter App & Live Room visibility saved independently!');
    }

    public function toggleActive(int $id)
    {
        $game = PlatformGame::findOrFail($id);
        $game->update(['is_enabled' => !$game->is_enabled]);
        return back()->with('success', "{$game->name} is now " . ($game->is_enabled ? 'Active in App' : 'Hidden from App') . '.');
    }

    public function uploadThumbnail(Request $request, int $id)
    {
        $game = PlatformGame::findOrFail($id);
        $request->validate([
            'thumbnail_file' => 'required|image|mimes:jpg,jpeg,png,webp,gif|max:5120',
        ]);

        $file = $request->file('thumbnail_file');
        $dir = public_path('uploads/games');
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: 'webp');
        $filename = 'game_' . $game->id . '_' . time() . '.' . $ext;
        $file->move($dir, $filename);

        $relativePath = 'uploads/games/' . $filename;
        $now = now();

        $game->update([
            'thumbnail_url'        => $relativePath,
            'thumbnail_updated_at' => $now,
        ]);

        if ($game->slug === 'ludo' && class_exists(\App\Models\Ludo\LudoGame::class)) {
            try {
                \App\Models\Ludo\LudoGame::where('slug', 'ludo-multiplayer')->update(['thumbnail' => $relativePath]);
            } catch (\Throwable $e) {}
        }

        $publicUrl = asset($relativePath) . '?v=' . $now->timestamp;

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success'       => true,
                'message'       => "{$game->name} thumbnail updated!",
                'thumbnail_url' => $publicUrl,
                'relative_path' => $relativePath,
            ]);
        }

        return back()->with('success', "{$game->name} thumbnail updated!");
    }

    public function update(Request $request, int $id)
    {
        $game = PlatformGame::findOrFail($id);
        $validated = $request->validate([
            'name'                     => 'required|string|max:120',
            'description'              => 'nullable|string|max:500',
            'thumbnail_file'           => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:5120',
            'rtp_percentage'           => 'required|numeric|min:10|max:99',
            'min_bet_coins'            => 'required|integer|min:1',
            'max_bet_coins'            => 'required|integer|gte:min_bet_coins',
            'sort_order'               => 'nullable|integer|min:0',
            'max_participants'         => 'nullable|integer|min:1|max:100',
            'daily_play_limit'         => 'nullable|integer|min:0|max:1000',
            'waiting_time_seconds'     => 'nullable|integer|min:5|max:120',
            'session_duration_seconds' => 'nullable|integer|min:30|max:3600',
            'winner_xp'                => 'nullable|integer|min:0|max:5000',
            'participation_xp'         => 'nullable|integer|min:0|max:5000',
            'host_xp'                  => 'nullable|integer|min:0|max:5000',
        ]);

        $thumbPath = $game->thumbnail_url;
        $thumbUpdatedAt = $game->thumbnail_updated_at;
        if ($request->hasFile('thumbnail_file')) {
            $file = $request->file('thumbnail_file');
            $dir = public_path('uploads/games');
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            $ext = strtolower($file->getClientOriginalExtension() ?: 'webp');
            $filename = 'game_' . $game->id . '_' . time() . '.' . $ext;
            $file->move($dir, $filename);
            $thumbPath = 'uploads/games/' . $filename;
            $thumbUpdatedAt = now();
        }

        $game->update([
            'name'                     => trim($validated['name']),
            'description'              => $validated['description'] ?? $game->description,
            'thumbnail_url'            => $thumbPath,
            'thumbnail_updated_at'     => $thumbUpdatedAt,
            'rtp_percent'              => $validated['rtp_percentage'],
            'min_bet_coins'            => $validated['min_bet_coins'],
            'max_bet_coins'            => $validated['max_bet_coins'],
            'sort_order'               => (int) ($validated['sort_order'] ?? $game->sort_order),
            'is_master_active'         => $request->boolean('is_master_active'),
            'is_featured'              => $request->boolean('is_featured'),
            'supports_solo'            => $request->boolean('supports_solo'),
            'supports_1v1'             => $request->boolean('supports_1v1'),
            'supports_multiplayer'     => $request->boolean('supports_multiplayer'),
            'supports_spectator'       => $request->boolean('supports_spectator'),
            'supports_shared_session'  => $request->boolean('supports_shared_session'),
            'max_participants'         => (int) ($validated['max_participants'] ?? $game->max_participants),
            'daily_play_limit'         => (int) ($validated['daily_play_limit'] ?? $game->daily_play_limit ?? 0),
            'allow_host_start'         => $request->boolean('allow_host_start'),
            'allow_viewers_join'       => $request->boolean('allow_viewers_join'),
            'allow_host_participate'   => $request->boolean('allow_host_participate'),
            'waiting_time_seconds'     => (int) ($validated['waiting_time_seconds'] ?? $game->waiting_time_seconds),
            'session_duration_seconds' => (int) ($validated['session_duration_seconds'] ?? $game->session_duration_seconds),
            'reconnection_support'     => $request->boolean('reconnection_support'),
            'free_play_mode'           => $request->boolean('free_play_mode'),
            'disable_coin_wagering'    => $request->boolean('disable_coin_wagering'),
            'enable_xp'                => $request->boolean('enable_xp'),
            'winner_xp'                => (int) ($validated['winner_xp'] ?? $game->winner_xp),
            'participation_xp'         => (int) ($validated['participation_xp'] ?? $game->participation_xp),
            'host_xp'                  => (int) ($validated['host_xp'] ?? $game->host_xp),
            'leaderboard_eligible'     => $request->boolean('leaderboard_eligible'),
        ]);

        return back()->with('success', "{$game->name} configuration updated!");
    }
}
