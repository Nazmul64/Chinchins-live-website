<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlatformGame;
use App\Models\Uno\UnoGame;
use App\Models\Uno\UnoMatch;
use Illuminate\Http\Request;

class UnoAdminController extends Controller
{
    public function index()
    {
        $game = UnoGame::getDefault();
        $stats = [
            'total_matches'     => UnoMatch::count(),
            'active_matches'    => UnoMatch::where('status', 'playing')->count(),
            'completed_matches' => UnoMatch::where('status', 'finished')->count(),
            'daily_matches'     => UnoMatch::whereDate('created_at', today())->count(),
        ];
        $matches = UnoMatch::latest('id')->limit(25)->get();

        return view('admin.uno.index', compact('game', 'stats', 'matches'));
    }

    public function updateSettings(Request $request)
    {
        $game = UnoGame::getDefault();
        $validated = $request->validate([
            'name'           => 'required|string|max:120',
            'description'    => 'nullable|string|max:500',
            'target_score'   => 'required|integer|min:50|max:1000',
            'status'         => 'required|in:active,disabled,maintenance',
            'thumbnail_file' => 'nullable|image|max:4096',
        ]);

        $thumbPath = $game->thumbnail;
        if ($request->hasFile('thumbnail_file')) {
            $file = $request->file('thumbnail_file');
            $fname = 'uno_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('games/uno'), $fname);
            $thumbPath = 'games/uno/' . $fname;
        }

        $showApp = $request->boolean('show_in_flutter_app');
        $showLive = $request->boolean('show_in_live_room');

        $game->update([
            'name'                => trim($validated['name']),
            'description'         => $validated['description'],
            'thumbnail'           => $thumbPath,
            'target_score'        => (int) $validated['target_score'],
            'status'              => $validated['status'],
            'show_in_flutter_app' => $showApp,
            'show_in_live_room'   => $showLive,
        ]);

        PlatformGame::where('slug', 'uno-4-colors')->update([
            'is_master_active'  => $validated['status'] === 'active',
            'is_enabled'        => $showApp,
            'show_in_live_room' => $showLive,
            'thumbnail_url'     => $thumbPath ?: 'games/uno/thumbnail.jpg',
        ]);

        return back()->with('success', '4 Colors (UNO) settings & visibility saved!');
    }

    public function closeMatch(int $id)
    {
        $match = UnoMatch::findOrFail($id);
        $match->update(['status' => 'aborted', 'finished_at' => now()]);
        return back()->with('success', "Match #{$match->match_code} closed.");
    }
}
