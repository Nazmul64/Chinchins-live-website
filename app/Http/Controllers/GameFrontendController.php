<?php

namespace App\Http\Controllers;

use App\Models\PlatformGame;

class GameFrontendController extends Controller
{
    public function lobby()
    {
        $games = PlatformGame::where('is_enabled', true)->orderBy('sort_order')->get();
        return view('games.lobby', compact('games'));
    }

    public function play(string $gameKey)
    {
        $game = PlatformGame::where('slug', $gameKey)->firstOrFail();
        $activeGames = PlatformGame::where('is_enabled', true)->orderBy('sort_order')->get();
        return view('games.play', compact('game', 'activeGames'));
    }
}
