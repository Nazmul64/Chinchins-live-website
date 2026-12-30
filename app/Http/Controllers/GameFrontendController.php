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
        $launchUrl = $game->effective_launch_url;
        if (!str_contains($launchUrl, '/games/play/')) {
            return redirect()->to($launchUrl);
        }
        $activeGames = PlatformGame::where('is_enabled', true)->orderBy('sort_order')->get();
        return view('games.play', compact('game', 'activeGames'));
    }
}
