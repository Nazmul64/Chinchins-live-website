<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TicTacToe\TicTacToeGame;
use App\Models\TicTacToe\TicTacToeMatch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TicTacToeAdminController extends Controller
{
    public function index(): View
    {
        $game = TicTacToeGame::firstOrCreate(
            ['slug' => 'tic-tac-toe'],
            ['name' => 'Play Tic Tac Toe']
        );

        $stats = [
            'total_matches'    => TicTacToeMatch::count(),
            'finished_matches' => TicTacToeMatch::where('status', 'finished')->count(),
            'custom_matches'   => TicTacToeMatch::where('mode', 'custom')->count(),
            'total_rounds'     => (int) TicTacToeMatch::sum('total_rounds'),
        ];

        $matches = TicTacToeMatch::orderByDesc('id')->paginate(20);

        return view('admin.tictactoe.index', compact('game', 'stats', 'matches'));
    }

    public function updateConfig(Request $request): RedirectResponse
    {
        $game = TicTacToeGame::firstOrCreate(['slug' => 'tic-tac-toe']);

        $data = $request->validate([
            'name'                   => 'required|string|max:120',
            'default_mode'           => 'required|in:classic,custom',
            'default_board_size'     => 'required|integer|min:3|max:7',
            'default_win_length'     => 'required|integer|min:3|max:7',
            'match_duration_seconds' => 'required|integer|min:30|max:600',
            'entry_fee'              => 'required|integer|min:0',
            'winner_reward'          => 'required|integer|min:0',
        ]);

        $data['default_win_length'] = min((int) $data['default_board_size'], (int) $data['default_win_length']);
        $data['is_active'] = $request->boolean('is_active');
        $data['show_in_live_room'] = $request->boolean('show_in_live_room');
        $data['show_in_voice_room'] = $request->boolean('show_in_voice_room');

        $game->update($data);

        return back()->with('success', 'Play Tic Tac Toe settings updated successfully!');
    }

    public function destroyMatch(TicTacToeMatch $match): RedirectResponse
    {
        $match->delete();
        return back()->with('success', 'Tic Tac Toe match record deleted.');
    }
}
