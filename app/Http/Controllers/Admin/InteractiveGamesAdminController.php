<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MultiplayerGame\GamePlayer;
use App\Models\MultiplayerGame\GameRoom;
use App\Models\MultiplayerGame\GameSession;
use App\Models\MultiplayerGame\GameSpectator;
use App\Models\PlatformGame;
use App\Services\MultiplayerGame\InteractiveGameService;
use Illuminate\Http\Request;

class InteractiveGamesAdminController extends Controller
{
    public function __construct(protected InteractiveGameService $service) {}

    public function index()
    {
        $game = $this->service->getCarromGame()->load('modes');

        $stats = [
            'active_rooms'      => GameRoom::whereIn('status', ['waiting', 'playing', 'paused'])->count(),
            'total_players'     => GamePlayer::distinct('user_id')->count('user_id'),
            'total_spectators'  => GameSpectator::whereNull('left_at')->count(),
            'ongoing_matches'   => GameSession::whereIn('status', ['playing', 'paused'])->count(),
            'completed_matches' => GameSession::where('status', 'finished')->count(),
            'cancelled_matches' => GameSession::where('status', 'cancelled')->count(),
        ];

        $rooms = GameRoom::with(['host', 'players.user', 'spectators', 'activeSession'])
            ->latest('id')
            ->limit(25)
            ->get();

        return view('admin.interactive_games.index', compact('game', 'stats', 'rooms'));
    }

    public function updateConfig(Request $request)
    {
        $game = $this->service->getCarromGame();
        $validated = $request->validate([
            'name'                         => 'required|string|max:120',
            'description'                  => 'nullable|string|max:500',
            'min_players'                  => 'required|integer|min:2|max:4',
            'max_players'                  => 'required|integer|min:2|max:4|gte:min_players',
            'game_duration_seconds'        => 'required|integer|min:60|max:3600',
            'turn_duration_seconds'        => 'required|integer|min:10|max:120',
            'reconnection_timeout_seconds' => 'required|integer|min:15|max:300',
            'spectator_limit'              => 'required|integer|min:0|max:5000',
            'thumbnail_file'               => 'nullable|image|max:5120',
        ]);

        $thumb = $game->thumbnail;
        if ($request->hasFile('thumbnail_file')) {
            $file = $request->file('thumbnail_file');
            $dir = public_path('uploads/games');
            if (!is_dir($dir)) @mkdir($dir, 0775, true);
            $fname = 'carrom_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move($dir, $fname);
            $thumb = 'uploads/games/' . $fname;
        }

        $isEnabled = $request->boolean('is_enabled');
        $showApp = $request->boolean('show_in_flutter_app');
        $showLive = $request->boolean('show_in_live_room');
        $showVoice = $request->boolean('show_in_voice_room');

        $game->update([
            'name'                         => trim($validated['name']),
            'description'                  => $validated['description'],
            'thumbnail'                    => $thumb,
            'min_players'                  => (int) $validated['min_players'],
            'max_players'                  => (int) $validated['max_players'],
            'game_duration_seconds'        => (int) $validated['game_duration_seconds'],
            'turn_duration_seconds'        => (int) $validated['turn_duration_seconds'],
            'reconnection_timeout_seconds' => (int) $validated['reconnection_timeout_seconds'],
            'spectator_limit'              => (int) $validated['spectator_limit'],
            'is_enabled'                   => $isEnabled,
            'show_in_flutter_app'          => $showApp,
            'show_in_live_room'            => $showLive,
            'show_in_voice_room'           => $showVoice,
        ]);

        PlatformGame::where('slug', 'carrom')->update([
            'is_master_active'     => $isEnabled,
            'is_enabled'           => $showApp,
            'show_in_live_room'    => $showLive || $showVoice,
            'thumbnail_url'        => $thumb,
            'thumbnail_updated_at' => now(),
        ]);

        return back()->with('success', 'Carrom Multiplayer & Interactive Live Games settings saved!');
    }

    public function closeRoom(int $id)
    {
        $room = GameRoom::findOrFail($id);
        $room->update(['status' => 'cancelled', 'finished_at' => now()]);
        GameSession::where('room_id', $room->id)->whereIn('status', ['playing', 'paused'])->update(['status' => 'cancelled', 'finished_at' => now()]);
        return back()->with('success', "Interactive Room #{$room->room_code} closed.");
    }
}
