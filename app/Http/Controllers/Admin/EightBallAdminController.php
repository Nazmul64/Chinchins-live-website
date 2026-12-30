<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EightBall\EightBallGame;
use App\Models\EightBall\EightBallMatch;
use App\Models\EightBall\EightBallShot;
use App\Models\PlatformGame;
use Illuminate\Http\Request;

class EightBallAdminController extends Controller
{
    public function index()
    {
        $game = EightBallGame::getDefault();

        $stats = [
            'total_matches'     => EightBallMatch::count(),
            'active_matches'    => EightBallMatch::where('status', 'playing')->count(),
            'completed_matches' => EightBallMatch::where('status', 'finished')->count(),
            'total_shots'       => EightBallShot::count(),
            'daily_matches'     => EightBallMatch::whereDate('created_at', today())->count(),
            'total_fouls'       => (int) EightBallMatch::sum('fouls_count'),
        ];

        $matches = EightBallMatch::latest('id')->limit(25)->get();

        return view('admin.8ball.index', compact('game', 'stats', 'matches'));
    }

    public function updateSettings(Request $request)
    {
        $game = EightBallGame::getDefault();

        $validated = $request->validate([
            'name'                => 'required|string|max:120',
            'description'         => 'nullable|string|max:500',
            'status'              => 'required|in:active,disabled,maintenance',
            'default_view_mode'   => 'required|in:3d,2d',
            'default_table_theme' => 'required|in:blue,black,green',
            'thumbnail_file'      => 'nullable|image|max:4096',
        ]);

        $thumbPath = $game->thumbnail;
        if ($request->hasFile('thumbnail_file')) {
            $file = $request->file('thumbnail_file');
            $fname = '8ball_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('games/8ball'), $fname);
            $thumbPath = 'games/8ball/' . $fname;
        }

        $showApp = $request->boolean('show_in_flutter_app');
        $showLive = $request->boolean('show_in_live_room');

        $game->update([
            'name'                      => trim($validated['name']),
            'description'               => $validated['description'],
            'thumbnail'                 => $thumbPath,
            'status'                    => $validated['status'],
            'default_view_mode'         => $validated['default_view_mode'],
            'default_table_theme'       => $validated['default_table_theme'],
            'enable_practice'           => $request->boolean('enable_practice'),
            'enable_vs_cpu'             => $request->boolean('enable_vs_cpu'),
            'enable_2p_local'           => $request->boolean('enable_2p_local'),
            'enable_online_multiplayer' => $request->boolean('enable_online_multiplayer'),
            'show_in_flutter_app'       => $showApp,
            'show_in_live_room'         => $showLive,
        ]);

        PlatformGame::where('slug', '8-ball-pool')->update([
            'is_master_active'  => $validated['status'] === 'active',
            'is_enabled'        => $showApp,
            'show_in_live_room' => $showLive,
            'thumbnail_url'     => $thumbPath ?: 'games/8ball/thumbnail.webp',
        ]);

        return back()->with('success', '8 Ball Pool settings & visibility updated!');
    }

    public function closeMatch(int $id)
    {
        $match = EightBallMatch::findOrFail($id);
        $match->update(['status' => 'aborted', 'finished_at' => now()]);
        return back()->with('success', "Match #{$match->match_code} closed.");
    }
}
