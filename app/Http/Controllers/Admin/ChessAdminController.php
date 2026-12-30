<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chess\ChessGame;
use App\Models\Chess\ChessMatch;
use App\Models\PlatformGame;
use Illuminate\Http\Request;

class ChessAdminController extends Controller
{
    public function index()
    {
        $game = ChessGame::getDefault();
        $stats = [
            'total_matches'     => ChessMatch::count(),
            'active_matches'    => ChessMatch::where('status', 'playing')->count(),
            'completed_matches' => ChessMatch::where('status', 'finished')->count(),
            'daily_matches'     => ChessMatch::whereDate('created_at', today())->count(),
        ];
        $matches = ChessMatch::latest('id')->limit(25)->get();

        return view('admin.chess.index', compact('game', 'stats', 'matches'));
    }

    public function updateSettings(Request $request)
    {
        $game = ChessGame::getDefault();
        $validated = $request->validate([
            'name'               => 'required|string|max:120',
            'description'        => 'nullable|string|max:500',
            'default_difficulty' => 'required|in:easy,medium,hard',
            'status'             => 'required|in:active,disabled,maintenance',
            'thumbnail_file'     => 'nullable|image|max:4096',
        ]);

        $thumbPath = $game->thumbnail;
        if ($request->hasFile('thumbnail_file')) {
            $file = $request->file('thumbnail_file');
            $fname = 'chess_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('games/chess'), $fname);
            $thumbPath = 'games/chess/' . $fname;
        }

        $showApp = $request->boolean('show_in_flutter_app');
        $showLive = $request->boolean('show_in_live_room');

        $game->update([
            'name'                => trim($validated['name']),
            'description'         => $validated['description'],
            'thumbnail'           => $thumbPath,
            'default_difficulty'  => $validated['default_difficulty'],
            'status'              => $validated['status'],
            'show_in_flutter_app' => $showApp,
            'show_in_live_room'   => $showLive,
        ]);

        PlatformGame::where('slug', 'master-chess')->update([
            'is_master_active'  => $validated['status'] === 'active',
            'is_enabled'        => $showApp,
            'show_in_live_room' => $showLive,
            'thumbnail_url'     => $thumbPath ?: 'games/chess/thumbnail.jpg',
        ]);

        return back()->with('success', 'Master Chess settings & visibility saved!');
    }

    public function closeMatch(int $id)
    {
        $match = ChessMatch::findOrFail($id);
        $match->update(['status' => 'aborted', 'finished_at' => now()]);
        return back()->with('success', "Match #{$match->match_code} closed.");
    }
}
