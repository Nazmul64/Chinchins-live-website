<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Domino\DominoGame;
use App\Models\Domino\DominoMatch;
use App\Models\PlatformGame;
use Illuminate\Http\Request;

class DominoAdminController extends Controller
{
    public function index()
    {
        $game = DominoGame::getDefault();
        $stats = [
            'total_matches'     => DominoMatch::count(),
            'active_matches'    => DominoMatch::where('status', 'playing')->count(),
            'completed_matches' => DominoMatch::where('status', 'finished')->count(),
            'daily_matches'     => DominoMatch::whereDate('created_at', today())->count(),
        ];
        $matches = DominoMatch::latest('id')->limit(25)->get();

        return view('admin.domino.index', compact('game', 'stats', 'matches'));
    }

    public function updateSettings(Request $request)
    {
        $game = DominoGame::getDefault();
        $validated = $request->validate([
            'name'           => 'required|string|max:120',
            'description'    => 'nullable|string|max:500',
            'default_goal'   => 'required|integer|in:100,150,200',
            'status'         => 'required|in:active,disabled,maintenance',
            'thumbnail_file' => 'nullable|image|max:4096',
        ]);

        $thumbPath = $game->thumbnail;
        if ($request->hasFile('thumbnail_file')) {
            $file = $request->file('thumbnail_file');
            $fname = 'domino_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('games/domino'), $fname);
            $thumbPath = 'games/domino/' . $fname;
        }

        $showApp = $request->boolean('show_in_flutter_app');
        $showLive = $request->boolean('show_in_live_room');

        $game->update([
            'name'                => trim($validated['name']),
            'description'         => $validated['description'],
            'thumbnail'           => $thumbPath,
            'default_goal'        => (int) $validated['default_goal'],
            'status'              => $validated['status'],
            'show_in_flutter_app' => $showApp,
            'show_in_live_room'   => $showLive,
        ]);

        PlatformGame::where('slug', 'domino-block')->update([
            'is_master_active'  => $validated['status'] === 'active',
            'is_enabled'        => $showApp,
            'show_in_live_room' => $showLive,
            'thumbnail_url'     => $thumbPath ?: 'games/domino/thumbnail.jpg',
        ]);

        return back()->with('success', 'Domino Block settings & visibility saved!');
    }

    public function closeMatch(int $id)
    {
        $match = DominoMatch::findOrFail($id);
        $match->update(['status' => 'aborted', 'finished_at' => now()]);
        return back()->with('success', "Match #{$match->match_code} closed.");
    }
}
