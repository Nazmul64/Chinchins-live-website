<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Racing\RacingGame;
use App\Models\Racing\RacingMatch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RacingAdminController extends Controller
{
    public function index(): View
    {
        $game = RacingGame::firstOrCreate(
            ['slug' => 'tailwind-racing'],
            ['name' => 'Tail Wind Racing']
        );

        $stats = [
            'total_races'    => RacingMatch::count(),
            'finished_races' => RacingMatch::where('status', 'finished')->count(),
            'first_places'   => RacingMatch::where('finish_position', 1)->count(),
            'top_speed'      => (int) RacingMatch::max('top_speed_kmh'),
        ];

        $matches = RacingMatch::orderByDesc('id')->paginate(20);

        return view('admin.racing.index', compact('game', 'stats', 'matches'));
    }

    public function updateConfig(Request $request): RedirectResponse
    {
        $game = RacingGame::firstOrCreate(['slug' => 'tailwind-racing']);

        $data = $request->validate([
            'name'          => 'required|string|max:120',
            'default_track' => 'required|in:storm_coast,storm_sunset,red_highlands',
            'default_laps'  => 'required|integer|min:1|max:5',
            'total_cars'    => 'required|integer|min:4|max:12',
            'difficulty'    => 'required|in:easy,medium,hard',
            'entry_fee'     => 'required|integer|min:0',
            'winner_reward' => 'required|integer|min:0',
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['show_in_live_room'] = $request->boolean('show_in_live_room');
        $data['show_in_voice_room'] = $request->boolean('show_in_voice_room');

        $game->update($data);

        return back()->with('success', 'Tail Wind Racing settings updated successfully!');
    }

    public function destroyMatch(RacingMatch $match): RedirectResponse
    {
        $match->delete();
        return back()->with('success', 'Race record deleted.');
    }
}
