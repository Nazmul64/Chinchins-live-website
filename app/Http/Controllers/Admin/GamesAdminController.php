<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlatformGame;
use App\Models\PlatformGameBet;
use Illuminate\Http\Request;

class GamesAdminController extends Controller
{
    public function index(Request $request)
    {
        $category = $request->input('category', 'all');
        $search = trim((string) $request->input('search', ''));
        $tab = $request->input('tab', 'games'); // games | history

        $query = PlatformGame::orderBy('sort_order')->orderBy('id');
        if ($category !== 'all') {
            $query->where('category', $category);
        }
        if ($search !== '') {
            $query->where(fn($q) => $q->where('name', 'LIKE', "%{$search}%")->orWhere('slug', 'LIKE', "%{$search}%"));
        }

        $games = $query->get();
        $bets = PlatformGameBet::with(['game', 'user'])->latest()->paginate(20)->withQueryString();

        $stats = [
            'total_games'       => PlatformGame::count(),
            'enabled_games'     => PlatformGame::where('is_enabled', true)->count(),
            'live_room_games'   => PlatformGame::where('is_enabled', true)->where('show_in_live_room', true)->count(),
            'total_plays'       => (int) PlatformGame::sum('total_plays'),
            'total_bet_coins'   => (int) PlatformGame::sum('total_bet_coins'),
            'total_win_coins'   => (int) PlatformGame::sum('total_win_coins'),
        ];

        return view('admin.games.index', compact('games', 'bets', 'stats', 'category', 'search', 'tab'));
    }

    public function toggleEnabled(int $id)
    {
        $game = PlatformGame::findOrFail($id);
        $game->update(['is_enabled' => !$game->is_enabled]);
        return back()->with('success', "{$game->name} is now " . ($game->is_enabled ? 'ENABLED in Flutter App' : 'HIDDEN from Flutter App') . '.');
    }

    public function toggleLiveRoom(int $id)
    {
        $game = PlatformGame::findOrFail($id);
        $game->update(['show_in_live_room' => !$game->show_in_live_room]);
        return back()->with('success', "{$game->name} Live Room visibility updated.");
    }

    public function bulkSyncVisibility(Request $request)
    {
        $enabledIds = array_map('intval', (array) $request->input('enabled_ids', []));
        PlatformGame::query()->update(['is_enabled' => false]);
        if (!empty($enabledIds)) {
            PlatformGame::whereIn('id', $enabledIds)->update(['is_enabled' => true]);
        }
        return back()->with('success', count($enabledIds) . ' games selected and synced live to Flutter App!');
    }

    public function update(Request $request, int $id)
    {
        $game = PlatformGame::findOrFail($id);
        $validated = $request->validate([
            'name'          => 'required|string|max:120',
            'category'      => 'required|in:lottery,crash,slot,card,arcade',
            'icon_emoji'    => 'nullable|string|max:16',
            'min_bet_coins' => 'required|integer|min:1',
            'max_bet_coins' => 'required|integer|gte:min_bet_coins',
            'rtp_percent'   => 'required|numeric|min:50|max:99.5',
            'sort_order'    => 'nullable|integer|min:0',
            'thumbnail_url' => 'nullable|string|max:500',
            'launch_url'    => 'nullable|string|max:500',
            'description'   => 'nullable|string|max:500',
        ]);

        $game->update($validated);
        return back()->with('success', "{$game->name} settings updated!");
    }

    public function playPreview(string $slug)
    {
        $game = PlatformGame::where('slug', $slug)->firstOrFail();
        $recentBets = PlatformGameBet::with('user')->where('game_id', $game->id)->latest()->limit(10)->get();
        return view('games.play', compact('game', 'recentBets'));
    }
}
