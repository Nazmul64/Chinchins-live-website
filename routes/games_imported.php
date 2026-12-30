<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Imported Full Real Games Routes from F:\game
|--------------------------------------------------------------------------
*/

// Compatibility route aliases required by imported F:\game header.blade.php
Route::get('/games-dashboard', fn() => redirect()->route('games.lobby'))->name('dashboard');
Route::get('/games-home', fn() => redirect()->route('games.lobby'))->name('home');
Route::get('/games-register', fn() => redirect()->route('login'))->name('register');
Route::get('/games-api/gateways', fn() => response()->json(['status' => true, 'data' => \App\Models\PaymentMethod::where('is_active', true)->get()]))->name('dashboard.gateways');
Route::post('/games-api/deposit', fn() => response()->json(['status' => true, 'message' => 'Please use Chinchins Wallet to recharge Diamonds.']))->name('dashboard.deposit');
Route::post('/games-api/withdraw', fn() => response()->json(['status' => true, 'message' => 'Please use Chinchins Wallet to withdraw.']))->name('dashboard.withdraw');
Route::get('/games-api/kyc-status', fn() => response()->json(['status' => true, 'kyc_status' => 'approved']))->name('kyc.status');
Route::post('/games-api/kyc-submit', fn() => response()->json(['status' => true, 'message' => 'Submitted']))->name('kyc.submit');
Route::post('/games-api/exit-impersonation', fn() => redirect()->route('games.lobby'))->name('admin.exit-impersonation');

// Additional compatibility endpoints required by Crash/Aero/Slots/Mines game blades
Route::post('/games-api/update-theme', fn() => response()->json(['success' => true]))->name('dashboard.update-theme');
Route::post('/games-api/update-balance', function (\Illuminate\Http\Request $request) {
    $user = Auth::user();
    if (!$user) {
        return response()->json(['success' => true, 'balance' => 999999.00, 'demo' => true]);
    }
    $amount = (float) $request->input('amount', 0);
    $type = strtolower((string) $request->input('type', 'add'));
    $current = (float) ($user->coins ?? 0);
    if (in_array($type, ['deduct', 'subtract', 'bet', 'debit'], true)) {
        if ($current < abs($amount)) {
            return response()->json(['success' => false, 'message' => 'Insufficient balance', 'balance' => $current], 422);
        }
        $user->coins = max(0, $current - abs($amount));
    } elseif ($type === 'set') {
        $user->coins = max(0, $amount);
    } else {
        $user->coins = max(0, $current + $amount);
    }
    $user->save();
    return response()->json(['success' => true, 'balance' => (float) $user->coins, 'new_balance' => (float) $user->coins]);
})->name('dashboard.update-balance');

Route::post('/games-api/bet/place', function (\Illuminate\Http\Request $request) {
    $user = Auth::user();
    if (!$user) {
        return response()->json(['success' => true, 'balance' => 999999.00, 'demo' => true]);
    }
    $bet = max(0, (float) $request->input('bet_amount', $request->input('amount', 0)));
    $current = (float) ($user->coins ?? 0);
    if ($bet <= 0 || $current < $bet) {
        return response()->json(['success' => false, 'message' => 'Insufficient coins', 'balance' => $current], 422);
    }
    $user->coins = $current - $bet;
    $user->save();
    return response()->json([
        'success' => true,
        'bet_id' => uniqid('bet_'),
        'balance' => (float) $user->coins,
        'new_balance' => (float) $user->coins,
    ]);
})->name('game.bet.place');

Route::post('/games-api/bet/cashout', function (\Illuminate\Http\Request $request) {
    $user = Auth::user();
    if (!$user) {
        return response()->json(['success' => true, 'balance' => 999999.00, 'demo' => true]);
    }
    $win = max(0, (float) $request->input('win_amount', $request->input('payout', $request->input('amount', 0))));
    $user->coins = (float) ($user->coins ?? 0) + $win;
    $user->save();
    return response()->json([
        'success' => true,
        'win_amount' => $win,
        'balance' => (float) $user->coins,
        'new_balance' => (float) $user->coins,
    ]);
})->name('game.bet.cashout');

Route::get('/games-api/support/messages', fn() => response()->json(['success' => true, 'messages' => []]))->name('support.messages');
Route::post('/games-api/support/messages', fn() => response()->json(['success' => true, 'message' => 'Sent']))->name('support.messages.send');
Route::get('/games-api/transactions', fn() => response()->json(['success' => true, 'transactions' => []]))->name('dashboard.transactions');
Route::get('/games-api/referrals', fn() => response()->json(['success' => true, 'referrals' => []]))->name('dashboard.referrals');
Route::post('/games-api/transfer', fn() => response()->json(['success' => true]))->name('dashboard.transfer');
Route::post('/games-api/update-profile', fn() => response()->json(['success' => true]))->name('dashboard.update-profile');
Route::post('/games-api/change-password', fn() => response()->json(['success' => true]))->name('password.change');
Route::post('/games-api/blocked-checkin', fn() => response()->json(['success' => true]))->name('blocked.checkin');

// Crash / Aero / HelicopterX Games
Route::get('/play/{game?}', function ($game = null) {
    $gameParam = strtolower($game ?? request()->query('game', 'helicopterx'));
    $validGames = ['helicopterx', '1xaero', 'aero', 'crashx', 'crash'];
    if (!in_array($gameParam, $validGames, true)) {
        $gameParam = 'helicopterx';
    }
    if ($gameParam === '1xaero') {
        return view('customer.1xaero', ['game' => '1xaero']);
    }
    return view('customer.game', ['game' => $gameParam]);
})->name('play');

Route::get('/helicopterx', fn() => redirect()->route('play', ['game' => 'helicopterx']))->name('game.helicopterx');
Route::get('/1xaero', fn() => redirect()->route('play', ['game' => '1xaero']))->name('game.1xaero');
Route::get('/aero', fn() => redirect()->route('play', ['game' => 'aero']))->name('game.aero');
Route::get('/crashx', fn() => redirect()->route('play', ['game' => 'crashx']))->name('game.crashx');
Route::get('/crash', fn() => redirect()->route('play', ['game' => 'crash']))->name('game.crash');

Route::get('/gems-mines', fn() => view('customer.gems-mines'))->name('gems-mines');
Route::get('/elves-kingdom', fn() => view('customer.elves-kingdom'))->name('elves-kingdom');
Route::get('/treasure-climb', fn() => view('customer.treasure-climb'))->name('treasure-climb');
Route::get('/super-ace-deluxe', fn() => view('customer.super-ace-deluxe'))->name('super-ace-deluxe');
Route::get('/carrom', function (\Illuminate\Http\Request $request) {
    $players = [];
    try {
        $sessionUid = $request->query('session_uid');
        if ($sessionUid && \Illuminate\Support\Facades\Schema::hasTable('platform_game_sessions')) {
            $session = \App\Models\PlatformGameSession::with(['participants.user'])
                ->where('session_uid', $sessionUid)
                ->first();
            if ($session) {
                foreach ($session->participants->take(4) as $p) {
                    $u = $p->user;
                    if ($u) {
                        $avatar = $u->avatar_url ?? $u->profile_photo_url ?? $u->avatar ?? null;
                        if ($avatar && !str_starts_with($avatar, 'http')) {
                            $avatar = url('/' . ltrim($avatar, '/'));
                        }
                        $players[] = [
                            'id'     => $u->id,
                            'name'   => $u->display_name ?? $u->name ?? 'Player',
                            'avatar' => $avatar,
                            'isMe'   => Auth::check() && Auth::id() === $u->id,
                        ];
                    }
                }
            }
        }
        if (empty($players) && Auth::check()) {
            $me = Auth::user();
            $avatar = $me->avatar_url ?? $me->profile_photo_url ?? $me->avatar ?? null;
            if ($avatar && !str_starts_with($avatar, 'http')) {
                $avatar = url('/' . ltrim($avatar, '/'));
            }
            $players[] = [
                'id'     => $me->id,
                'name'   => $me->display_name ?? $me->name ?? 'You',
                'avatar' => $avatar,
                'isMe'   => true,
            ];
        }
    } catch (\Throwable $e) {}
    return view('games.carrom', ['livePlayers' => $players]);
})->name('game.carrom');
Route::get('/ludo', function (\Illuminate\Http\Request $request) {
    $players = [];
    try {
        $sessionUid = $request->query('session_uid');
        if ($sessionUid && \Illuminate\Support\Facades\Schema::hasTable('platform_game_sessions')) {
            $session = \App\Models\PlatformGameSession::with(['participants.user'])
                ->where('session_uid', $sessionUid)
                ->first();
            if ($session) {
                foreach ($session->participants->take(4) as $p) {
                    $u = $p->user;
                    if ($u) {
                        $avatar = $u->avatar_url ?? $u->profile_photo_url ?? $u->avatar ?? null;
                        if ($avatar && !str_starts_with($avatar, 'http')) {
                            $avatar = url('/' . ltrim($avatar, '/'));
                        }
                        $players[] = [
                            'id'     => $u->id,
                            'name'   => $u->name ?? $u->username ?? 'Player',
                            'avatar' => $avatar,
                            'isMe'   => Auth::check() && Auth::id() === $u->id,
                        ];
                    }
                }
            }
        }
        if (empty($players) && Auth::check()) {
            $me = Auth::user();
            $avatar = $me->avatar_url ?? $me->profile_photo_url ?? $me->avatar ?? null;
            if ($avatar && !str_starts_with($avatar, 'http')) {
                $avatar = url('/' . ltrim($avatar, '/'));
            }
            $players[] = [
                'id'     => $me->id,
                'name'   => $me->name ?? $me->username ?? 'You',
                'avatar' => $avatar,
                'isMe'   => true,
            ];
        }
    } catch (\Throwable $e) {
        // Fallback cleanly to guest/local mode when DB is offline
    }
    return view('games.ludo', ['livePlayers' => $players]);
})->name('game.ludo');

Route::get('/8ball', function (\Illuminate\Http\Request $request) {
    $gameConfig = \App\Models\EightBall\EightBallGame::getDefault();
    $players = [];
    try {
        if ($request->filled('players')) {
            $decoded = json_decode((string) $request->input('players'), true);
            if (is_array($decoded)) {
                $players = $decoded;
            }
        }
        if (empty($players) && auth()->check()) {
            $u = auth()->user();
            $players[] = [
                'name'   => $u->display_name ?? $u->name ?? 'Player 1',
                'avatar' => $u->avatar_url ?? asset('games/8ball/assets/ava-milo-idle.webp'),
            ];
        }
    } catch (\Throwable $e) {}
    return view('games.eight_ball', ['gameConfig' => $gameConfig, 'livePlayers' => $players]);
})->name('game.8ball');

Route::get('/uno', function (\Illuminate\Http\Request $request) {
    $gameConfig = \App\Models\Uno\UnoGame::getDefault();
    return view('games.uno', ['gameConfig' => $gameConfig]);
})->name('game.uno');

Route::get('/domino', function (\Illuminate\Http\Request $request) {
    $gameConfig = \App\Models\Domino\DominoGame::getDefault();
    return view('games.domino', ['gameConfig' => $gameConfig]);
})->name('game.domino');

Route::get('/chess', function (\Illuminate\Http\Request $request) {
    $gameConfig = \App\Models\Chess\ChessGame::getDefault();
    $players = [];
    try {
        if ($request->filled('players')) {
            $decoded = json_decode((string) $request->input('players'), true);
            if (is_array($decoded)) $players = $decoded;
        }
    } catch (\Throwable $e) {}
    return view('games.chess', ['gameConfig' => $gameConfig, 'livePlayers' => $players]);
})->name('game.chess');

Route::get('/snakes', function (\Illuminate\Http\Request $request) {
    $gameConfig = \App\Models\Snakes\SnakesGame::getDefault();
    $players = [];
    try {
        if ($request->filled('players')) {
            $decoded = json_decode((string) $request->input('players'), true);
            if (is_array($decoded)) $players = $decoded;
        }
    } catch (\Throwable $e) {}
    return view('games.snakes', ['gameConfig' => $gameConfig, 'livePlayers' => $players]);
})->name('game.snakes');

Route::get('/tictactoe', function (\Illuminate\Http\Request $request) {
    $gameConfig = \App\Models\TicTacToe\TicTacToeGame::firstOrCreate(
        ['slug' => 'tic-tac-toe'],
        ['name' => 'Play Tic Tac Toe']
    );
    $players = [];
    try {
        if ($request->filled('players')) {
            $decoded = json_decode((string) $request->input('players'), true);
            if (is_array($decoded)) $players = $decoded;
        }
    } catch (\Throwable $e) {}
    return view('games.tictactoe', ['gameConfig' => $gameConfig, 'livePlayers' => $players]);
})->name('game.tictactoe');

Route::get('/racing', function (\Illuminate\Http\Request $request) {
    $gameConfig = \App\Models\Racing\RacingGame::firstOrCreate(
        ['slug' => 'tailwind-racing'],
        ['name' => 'Tail Wind Racing']
    );
    $players = [];
    try {
        if ($request->filled('players')) {
            $decoded = json_decode((string) $request->input('players'), true);
            if (is_array($decoded)) $players = $decoded;
        }
    } catch (\Throwable $e) {}
    return view('games.racing', ['gameConfig' => $gameConfig, 'livePlayers' => $players]);
})->name('game.racing');

// WinGo Color & Number Prediction Lottery
Route::get('/wingo', [\App\Http\Controllers\WinGoController::class, 'index'])->name('wingo.index');
Route::prefix('games/wingo')->group(function () {
    Route::get('/', [\App\Http\Controllers\WinGoController::class, 'index'])->name('wingo.games.index');
    Route::get('/state', [\App\Http\Controllers\WinGoController::class, 'getState'])->name('wingo.state');
    Route::post('/bet', [\App\Http\Controllers\WinGoController::class, 'placeBet'])->name('wingo.bet');
    Route::get('/my-history', [\App\Http\Controllers\WinGoController::class, 'getMyHistory'])->name('wingo.myhistory');
});

// K3 Lottery Dice Game
Route::get('/k3', [\App\Http\Controllers\K3Controller::class, 'index'])->name('k3.index');
Route::prefix('games/k3')->group(function () {
    Route::get('/', [\App\Http\Controllers\K3Controller::class, 'index'])->name('k3.games.index');
    Route::get('/state', [\App\Http\Controllers\K3Controller::class, 'getState'])->name('k3.state');
    Route::post('/bet', [\App\Http\Controllers\K3Controller::class, 'placeBet'])->name('k3.bet');
    Route::get('/my-history', [\App\Http\Controllers\K3Controller::class, 'myHistory'])->name('k3.myhistory');
});

// TRX WinGo
Route::get('/trx-wingo', [\App\Http\Controllers\TrxWingoController::class, 'index'])->name('trxwingo.index');
Route::get('/trxwingo', [\App\Http\Controllers\TrxWingoController::class, 'index'])->name('trxwingo.direct');
Route::prefix('games/trx-wingo')->group(function () {
    Route::get('/', [\App\Http\Controllers\TrxWingoController::class, 'index'])->name('trxwingo.games.index');
    Route::get('/state', [\App\Http\Controllers\TrxWingoController::class, 'getState'])->name('trxwingo.state');
    Route::post('/bet', [\App\Http\Controllers\TrxWingoController::class, 'placeBet'])->name('trxwingo.bet');
    Route::get('/my-history', [\App\Http\Controllers\TrxWingoController::class, 'getMyHistory'])->name('trxwingo.myhistory');
});

// Big Bass Splash
Route::get('/big-bass-splash', [\App\Http\Controllers\BigBass\BigBassGameController::class, 'index'])->name('big-bass-splash');
Route::prefix('games/big-bass-splash')->group(function () {
    Route::get('/', [\App\Http\Controllers\BigBass\BigBassGameController::class, 'index'])->name('bigbass.index');
    Route::post('/spin', [\App\Http\Controllers\BigBass\BigBassGameController::class, 'spin'])->name('bigbass.spin');
});

// BonBon Bonanza
Route::get('/bonbon-bonanza', [\App\Http\Controllers\BonBon\BonbonGameController::class, 'index'])->name('bonbon-bonanza');
Route::get('/play-bonbon-bonanza', [\App\Http\Controllers\BonBon\BonbonGameController::class, 'index'])->name('bonbon.play');
Route::prefix('games/bonbon-bonanza')->group(function () {
    Route::get('/', [\App\Http\Controllers\BonBon\BonbonGameController::class, 'index'])->name('bonbon.index');
    Route::post('/spin', [\App\Http\Controllers\BonBon\BonbonGameController::class, 'spin'])->name('bonbon.spin');
});

// Lucky Joker 100
Route::get('/lucky-joker-100', [\App\Http\Controllers\LuckyJoker\LuckyJokerGameController::class, 'index'])->name('lucky-joker-100');
Route::prefix('games/lucky-joker-100')->group(function () {
    Route::get('/', [\App\Http\Controllers\LuckyJoker\LuckyJokerGameController::class, 'index'])->name('joker.index');
    Route::get('/state', [\App\Http\Controllers\LuckyJoker\LuckyJokerGameController::class, 'getState'])->name('joker.state');
    Route::post('/spin', [\App\Http\Controllers\LuckyJoker\LuckyJokerGameController::class, 'spin'])->name('luckyjoker.spin');
});
Route::post('/games/lucky-joker-100/spin-legacy', [\App\Http\Controllers\LuckyJoker\LuckyJokerGameController::class, 'spin'])->name('joker.spin');

// Fortune Gems 2
Route::get('/fortune-gems-2', [\App\Http\Controllers\FortuneGems\FortuneGemsGameController::class, 'index'])->name('fortune-gems-2');
Route::prefix('games/fortune-gems-2')->group(function () {
    Route::get('/', [\App\Http\Controllers\FortuneGems\FortuneGemsGameController::class, 'index'])->name('fortunegems.index');
    Route::post('/spin', [\App\Http\Controllers\FortuneGems\FortuneGemsGameController::class, 'spin'])->name('fortunegems.spin');
});

// Royal Emirates
Route::get('/royal-emirates', [\App\Http\Controllers\RoyalEmirates\RoyalEmiratesGameController::class, 'index'])->name('royal-emirates');
Route::prefix('games/royal-emirates')->group(function () {
    Route::get('/', [\App\Http\Controllers\RoyalEmirates\RoyalEmiratesGameController::class, 'index'])->name('royalemirates.index');
    Route::post('/spin', [\App\Http\Controllers\RoyalEmirates\RoyalEmiratesGameController::class, 'spin'])->name('royalemirates.spin');
});

// The Emirate
Route::get('/the-emirate', [\App\Http\Controllers\TheEmirate\EmirateGameController::class, 'index'])->name('the-emirate');
Route::prefix('games/the-emirate')->group(function () {
    Route::get('/', [\App\Http\Controllers\TheEmirate\EmirateGameController::class, 'index'])->name('emirate.index');
    Route::post('/spin', [\App\Http\Controllers\TheEmirate\EmirateGameController::class, 'spin'])->name('emirate.spin');
});

// Western Vault / Western Slot
Route::get('/western-slot', fn() => view('customer.western-slot'))->name('western-slot');
Route::get('/western', fn() => view('customer.western-slot'))->name('western');
Route::get('/western-vault', fn() => view('customer.western-slot'))->name('western-vault');
Route::prefix('games/western-vault')->group(function () {
    Route::get('/', fn() => view('customer.western-slot'))->name('western.index');
    Route::get('/state', [\App\Http\Controllers\WesternVault\WesternVaultGameController::class, 'getGameState'])->name('western.state');
    Route::post('/bet', [\App\Http\Controllers\WesternVault\WesternVaultGameController::class, 'placeBet'])->name('western.bet');
});

// Abyss of Glory / Temple of Fortune
Route::get('/temple-of-fortune', [\App\Http\Controllers\AbyssOfGlory\AbyssGameController::class, 'index'])->name('temple-of-fortune');
Route::get('/abyss-of-glory', [\App\Http\Controllers\AbyssOfGlory\AbyssGameController::class, 'index'])->name('abyss.direct');
Route::prefix('games/temple-of-fortune')->group(function () {
    Route::get('/', [\App\Http\Controllers\AbyssOfGlory\AbyssGameController::class, 'index'])->name('abyss.index');
    Route::get('/state', [\App\Http\Controllers\AbyssOfGlory\AbyssGameController::class, 'getGameState'])->name('abyss.state');
    Route::post('/bet', [\App\Http\Controllers\AbyssOfGlory\AbyssGameController::class, 'placeBet'])->name('abyss.bet');
});

// Burning Hot
Route::get('/burning-hot', [\App\Http\Controllers\BurningHot\BurningHotGameController::class, 'index'])->name('burning-hot');
Route::prefix('games/burning-hot')->group(function () {
    Route::get('/', [\App\Http\Controllers\BurningHot\BurningHotGameController::class, 'index'])->name('burninghot.index');
    Route::get('/state', [\App\Http\Controllers\BurningHot\BurningHotGameController::class, 'getState'])->name('burninghot.state');
    Route::post('/spin', [\App\Http\Controllers\BurningHot\BurningHotGameController::class, 'spin'])->name('burninghot.spin');
});

// Crystal
Route::get('/crystal', [\App\Http\Controllers\Crystal\CrystalGameController::class, 'index'])->name('crystal');
Route::prefix('games/crystal')->group(function () {
    Route::get('/', [\App\Http\Controllers\Crystal\CrystalGameController::class, 'index'])->name('crystal.index');
    Route::get('/state', [\App\Http\Controllers\Crystal\CrystalGameController::class, 'getState'])->name('crystal.state');
    Route::post('/spin', [\App\Http\Controllers\Crystal\CrystalGameController::class, 'spin'])->name('crystal.spin');
});

// Roman Slots
Route::get('/roman-slot', [\App\Http\Controllers\RomanSlots\RomanSlotsGameController::class, 'index'])->name('roman-slot');
Route::prefix('games/roman-slots')->group(function () {
    Route::get('/', [\App\Http\Controllers\RomanSlots\RomanSlotsGameController::class, 'index'])->name('romanslots.index');
    Route::get('/state', [\App\Http\Controllers\RomanSlots\RomanSlotsGameController::class, 'getState'])->name('romanslots.state');
    Route::post('/spin', [\App\Http\Controllers\RomanSlots\RomanSlotsGameController::class, 'spin'])->name('romanslots.spin');
});

// Easter Slots
Route::get('/easter-slot', [\App\Http\Controllers\EasterSlots\EasterSlotsGameController::class, 'index'])->name('easter-slot');
Route::prefix('games/easter-slots')->group(function () {
    Route::get('/', [\App\Http\Controllers\EasterSlots\EasterSlotsGameController::class, 'index'])->name('easterslots.index');
    Route::get('/state', [\App\Http\Controllers\EasterSlots\EasterSlotsGameController::class, 'getState'])->name('easterslots.state');
    Route::post('/spin', [\App\Http\Controllers\EasterSlots\EasterSlotsGameController::class, 'spin'])->name('easterslots.spin');
});

// Juice Slots
Route::get('/juice-slots', [\App\Http\Controllers\JuiceSlots\JuiceSlotsGameController::class, 'index'])->name('juice-slots');
Route::prefix('games/juice-slots')->group(function () {
    Route::get('/', [\App\Http\Controllers\JuiceSlots\JuiceSlotsGameController::class, 'index'])->name('juiceslots.index');
    Route::get('/state', [\App\Http\Controllers\JuiceSlots\JuiceSlotsGameController::class, 'getState'])->name('juiceslots.state');
    Route::post('/spin', [\App\Http\Controllers\JuiceSlots\JuiceSlotsGameController::class, 'spin'])->name('juiceslots.spin');
});

// Gates of Olympus
Route::get('/gates-of-olympus', [\App\Http\Controllers\OlympusGameController::class, 'index'])->name('gates-of-olympus');
Route::get('/api/olympus/config', [\App\Http\Controllers\OlympusGameController::class, 'getConfig'])->name('olympus.config');
Route::post('/api/olympus/spin', [\App\Http\Controllers\OlympusGameController::class, 'spin'])->name('olympus.spin');
Route::get('/api/olympus/history', [\App\Http\Controllers\OlympusGameController::class, 'history'])->name('olympus.history');

// Boxing King
Route::get('/boxing-king', [\App\Http\Controllers\BoxingKing\BoxingKingGameController::class, 'index'])->name('boxing-king');
Route::prefix('games/boxing-king')->group(function () {
    Route::get('/', [\App\Http\Controllers\BoxingKing\BoxingKingGameController::class, 'index'])->name('boxing.index');
    Route::post('/spin', [\App\Http\Controllers\BoxingKing\BoxingKingGameController::class, 'spin'])->name('boxing.spin');
});

// Heads or Tails
Route::get('/heads-or-tails', [\App\Http\Controllers\HeadsOrTails\HeadsTailsGameController::class, 'index'])->name('heads-or-tails');
Route::prefix('games/heads-or-tails')->group(function () {
    Route::get('/', [\App\Http\Controllers\HeadsOrTails\HeadsTailsGameController::class, 'index'])->name('headstails.index');
    Route::get('/state', [\App\Http\Controllers\HeadsOrTails\HeadsTailsGameController::class, 'getGameState'])->name('headstails.state');
    Route::post('/bet', [\App\Http\Controllers\HeadsOrTails\HeadsTailsGameController::class, 'placeBet'])->name('headstails.bet');
    Route::post('/toss', [\App\Http\Controllers\HeadsOrTails\HeadsTailsGameController::class, 'instantToss'])->name('heads_tails.toss');
    Route::post('/cashout', [\App\Http\Controllers\HeadsOrTails\HeadsTailsGameController::class, 'cashout'])->name('heads_tails.cashout');
});
Route::get('/heads-or-tails/fixed', fn() => view('customer.heads-or-tails-game'))->name('heads-or-tails.fixed');
Route::get('/heads-or-tails/doubling', fn() => view('customer.heads-or-tails-doubling'))->name('heads-or-tails.doubling');

// Under and Over 7
Route::get('/under-and-over-7', [\App\Http\Controllers\UnderAndOver7\UnderAndOver7GameController::class, 'index'])->name('under-and-over-7');
Route::get('/under-and-over', [\App\Http\Controllers\UnderAndOver7\UnderAndOver7GameController::class, 'index'])->name('under-and-over');
Route::get('/underover7', [\App\Http\Controllers\UnderAndOver7\UnderAndOver7GameController::class, 'index'])->name('underover7');
Route::prefix('games/under-and-over-7')->group(function () {
    Route::get('/', [\App\Http\Controllers\UnderAndOver7\UnderAndOver7GameController::class, 'index'])->name('underover.index');
    Route::get('/state', [\App\Http\Controllers\UnderAndOver7\UnderAndOver7GameController::class, 'getState'])->name('underover.state');
    Route::post('/bet', [\App\Http\Controllers\UnderAndOver7\UnderAndOver7GameController::class, 'placeBet'])->name('underover.bet');
    Route::get('/history', [\App\Http\Controllers\UnderAndOver7\UnderAndOver7GameController::class, 'getHistory'])->name('underover.history');
});

// Card Games 21 (Blackjack)
Route::get('/card-games-21', [\App\Http\Controllers\CardGames21\CardGames21GameController::class, 'index'])->name('card-games-21');
Route::get('/card-game-21', fn() => redirect()->route('card-games-21'))->name('card-game-21');
Route::prefix('games/card-games-21')->group(function () {
    Route::get('/', [\App\Http\Controllers\CardGames21\CardGames21GameController::class, 'index'])->name('card21.index');
    Route::get('/state', [\App\Http\Controllers\CardGames21\CardGames21GameController::class, 'getState'])->name('card21.state');
    Route::post('/deal', [\App\Http\Controllers\CardGames21\CardGames21GameController::class, 'startRound'])->name('card21.deal');
    Route::post('/hit', [\App\Http\Controllers\CardGames21\CardGames21GameController::class, 'hit'])->name('card21.hit');
    Route::post('/stand', [\App\Http\Controllers\CardGames21\CardGames21GameController::class, 'stand'])->name('card21.stand');
});

// Indian Poker (Teen Patti)
Route::get('/indian-poker', [\App\Http\Controllers\IndianPoker\IndianPokerGameController::class, 'index'])->name('indian-poker');
Route::get('/indian_poker', fn() => redirect()->route('indian-poker'))->name('indian_poker');
Route::prefix('games/indian-poker')->group(function () {
    Route::get('/', [\App\Http\Controllers\IndianPoker\IndianPokerGameController::class, 'index'])->name('indianpoker.index');
    Route::get('/state', [\App\Http\Controllers\IndianPoker\IndianPokerGameController::class, 'getState'])->name('indianpoker.state');
    Route::post('/bet', [\App\Http\Controllers\IndianPoker\IndianPokerGameController::class, 'placeBet'])->name('indianpoker.bet');
    Route::get('/history', [\App\Http\Controllers\IndianPoker\IndianPokerGameController::class, 'getHistory'])->name('indianpoker.history');
});
Route::post('/api/indian-poker/bet', [\App\Http\Controllers\Api\IndianPokerController::class, 'placeBet'])->middleware('auth');
Route::post('/api/indian-poker/place-bet', [\App\Http\Controllers\Api\IndianPokerController::class, 'placeBet'])->middleware('auth');

// Live Balance Endpoint used by Imported Games JS
Route::get('/api/user/live-balance', function () {
    if (Auth::check()) {
        $user = Auth::user()->fresh();
        $isAdmin = method_exists($user, 'canAccessAdmin') && $user->canAccessAdmin();
        $bal = $isAdmin ? 999999.00 : (float) ($user->coins ?? $user->wallet_balance ?? 0);
        return response()->json([
            'success'            => true,
            'is_admin_free_test' => $isAdmin,
            'balance'            => $bal,
            'currency'           => $isAdmin ? 'FREE' : ($user->currency_code ?: 'BDT'),
            'formatted_balance'  => number_format($bal, 2, '.', ''),
        ]);
    }
    return response()->json(['success' => true, 'balance' => 999999.00, 'formatted' => '999,999.00', 'demo' => true]);
})->name('user.live-balance');

// Signed Embedded WebView Auto-Login Bridge for Flutter App (No external browser or re-login needed)
Route::get('/games/webview-launch/{slug}', function (\Illuminate\Http\Request $request, string $slug) {
    if (!$request->hasValidSignature()) {
        abort(403, 'Invalid or expired game launch signature.');
    }

    $uid = (int) $request->query('uid', 0);
    if ($uid > 0) {
        $user = \App\Models\User::find($uid);
        if ($user) {
            Auth::login($user);
        }
    }

    $game = \App\Models\PlatformGame::where('slug', $slug)
        ->where('is_master_active', true)
        ->first();

    if (!$game) {
        abort(404, 'Game is currently disabled.');
    }

    $queryParams = array_filter([
        'embedded'    => '1',
        'session_uid' => $request->query('session_uid'),
        'free_play'   => $request->query('free_play', $game->free_play_mode ? '1' : '0'),
    ]);

    $target = $game->effective_launch_url;
    if (!empty($queryParams)) {
        $target .= (str_contains($target, '?') ? '&' : '?') . http_build_query($queryParams);
    }

    return redirect()->to($target);
})->name('games.webview-launch');
