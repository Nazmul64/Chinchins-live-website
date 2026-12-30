<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlatformGame;
use App\Modules\LiveGaming\Models\LiveGamePlayer;
use App\Modules\LiveGaming\Models\LiveGameSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LiveGamingAdminController extends Controller
{
    public function index(): View
    {
        $popular = LiveGameSession::select('game_type', DB::raw('COUNT(*) as total'))
            ->groupBy('game_type')
            ->orderByDesc('total')
            ->first();

        $stats = [
            'total_sessions'   => LiveGameSession::count(),
            'active_rooms'     => LiveGameSession::whereIn('session_status', ['waiting', 'inviting', 'ready', 'starting', 'playing', 'paused'])->count(),
            'total_players'    => LiveGamePlayer::count(),
            'finished_matches' => LiveGameSession::where('session_status', 'finished')->count(),
            'popular_game'     => $popular ? ucwords(str_replace('-', ' ', $popular->game_type)) : 'Ludo Classic',
        ];

        $sessions = LiveGameSession::with(['host', 'game', 'players.user'])
            ->orderByDesc('id')
            ->paginate(20);

        $liveGames = PlatformGame::where('show_in_live_room', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('admin.live-gaming.index', compact('stats', 'sessions', 'liveGames'));
    }

    public function closeSession(LiveGameSession $session): RedirectResponse
    {
        $session->update([
            'session_status' => 'cancelled',
            'finished_at'    => now(),
        ]);

        return back()->with('success', "Live Gaming session {$session->session_uid} closed.");
    }
}
