<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlatformGame;
use App\Models\PlatformGameRound;
use Illuminate\Http\Request;

class GamesAdminController extends Controller
{
    public function index(Request $request)
    {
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
            'total_games'    => PlatformGame::count(),
            'active_games'   => PlatformGame::where('is_enabled', true)->count(),
            'live_games'     => PlatformGame::where('is_enabled', true)->where('show_in_live_room', true)->count(),
            'total_bets'     => $totalBets,
            'total_payouts'  => $totalWins,
            'net_profit'     => $totalBets - $totalWins,
        ];

        $recentRounds = PlatformGameRound::with(['user', 'game'])->latest()->limit(20)->get();

        return view('admin.games.index', compact('games', 'stats', 'category', 'search', 'recentRounds'));
    }

    public function bulkVisibility(Request $request)
    {
        $activeIds = array_map('intval', (array) $request->input('active_ids', []));
        $liveIds = array_map('intval', (array) $request->input('live_ids', []));

        PlatformGame::query()->update(['is_enabled' => false, 'show_in_live_room' => false]);

        if (!empty($activeIds)) {
            PlatformGame::whereIn('id', $activeIds)->update(['is_enabled' => true]);
        }
        if (!empty($liveIds)) {
            PlatformGame::whereIn('id', $liveIds)->update(['show_in_live_room' => true, 'is_enabled' => true]);
        }

        return back()->with('success', 'App & Live Room game visibility updated! Only checked games will show in the Flutter app.');
    }

    public function toggleActive(int $id)
    {
        $game = PlatformGame::findOrFail($id);
        $game->update(['is_enabled' => !$game->is_enabled]);
        return back()->with('success', "{$game->name} is now " . ($game->is_enabled ? 'Active in App' : 'Hidden from App') . '.');
    }

    public function update(Request $request, int $id)
    {
        $game = PlatformGame::findOrFail($id);
        $validated = $request->validate([
            'name'           => 'required|string|max:120',
            'rtp_percentage' => 'required|numeric|min:10|max:99',
            'min_bet_coins'  => 'required|integer|min:1',
            'max_bet_coins'  => 'required|integer|gte:min_bet_coins',
            'sort_order'     => 'nullable|integer|min:0',
            'is_featured'    => 'nullable|boolean',
        ]);

        $game->update([
            'name'          => trim($validated['name']),
            'rtp_percent'   => $validated['rtp_percentage'],
            'min_bet_coins' => $validated['min_bet_coins'],
            'max_bet_coins' => $validated['max_bet_coins'],
            'sort_order'    => (int) ($validated['sort_order'] ?? $game->sort_order),
            'is_featured'   => $request->boolean('is_featured'),
        ]);

        return back()->with('success', "{$game->name} settings updated!");
    }
}
