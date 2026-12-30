<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlatformGame;
use App\Models\Snakes\SnakesGame;
use App\Models\Snakes\SnakesMatch;
use Illuminate\Http\Request;

class SnakesAdminController extends Controller
{
    public function index()
    {
        $game = SnakesGame::getDefault();
        $stats = [
            'total_matches'     => SnakesMatch::count(),
            'active_matches'    => SnakesMatch::where('status', 'playing')->count(),
            'completed_matches' => SnakesMatch::where('status', 'finished')->count(),
            'daily_matches'     => SnakesMatch::whereDate('created_at', today())->count(),
        ];
        $matches = SnakesMatch::latest('id')->limit(25)->get();

        return view('admin.snakes.index', compact('game', 'stats', 'matches'));
    }

    public function updateSettings(Request $request)
    {
        $game = SnakesGame::getDefault();
        $validated = $request->validate([
            'name'           => 'required|string|max:120',
            'description'    => 'nullable|string|max:500',
            'default_theme'  => 'required|in:snakes,chutes',
            'status'         => 'required|in:active,disabled,maintenance',
            'thumbnail_file' => 'nullable|image|max:4096',
        ]);

        $thumbPath = $game->thumbnail;
        if ($request->hasFile('thumbnail_file')) {
            $file = $request->file('thumbnail_file');
            $fname = 'snakes_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('games/snakes'), $fname);
            $thumbPath = 'games/snakes/' . $fname;
        }

        $showApp = $request->boolean('show_in_flutter_app');
        $showLive = $request->boolean('show_in_live_room');

        $game->update([
            'name'                => trim($validated['name']),
            'description'         => $validated['description'],
            'thumbnail'           => $thumbPath,
            'default_theme'       => $validated['default_theme'],
            'extra_turn_on_6'     => $request->boolean('extra_turn_on_6', true),
            'status'              => $validated['status'],
            'show_in_flutter_app' => $showApp,
            'show_in_live_room'   => $showLive,
        ]);

        PlatformGame::where('slug', 'snakes-and-ladders')->update([
            'is_master_active'  => $validated['status'] === 'active',
            'is_enabled'        => $showApp,
            'show_in_live_room' => $showLive,
            'thumbnail_url'     => $thumbPath ?: 'games/snakes/thumbnail.jpg',
        ]);

        return back()->with('success', 'Snakes and Ladders settings & visibility saved!');
    }

    public function closeMatch(int $id)
    {
        $match = SnakesMatch::findOrFail($id);
        $match->update(['status' => 'aborted', 'finished_at' => now()]);
        return back()->with('success', "Match #{$match->match_code} closed.");
    }
}
