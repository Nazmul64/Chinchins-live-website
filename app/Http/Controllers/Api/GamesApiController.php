<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PlatformGame;
use App\Models\PlatformGameRound;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GamesApiController extends Controller
{
    protected function resolveUser(Request $request): ?User
    {
        if ($u = $request->user('sanctum') ?? $request->user()) return $u;
        if (Auth::guard('sanctum')->check()) return Auth::guard('sanctum')->user();

        $token = $request->bearerToken() ?: $request->header('Authorization');
        if ($token && class_exists('\Laravel\Sanctum\PersonalAccessToken')) {
            $clean = trim(str_replace(['Bearer', 'bearer'], '', $token));
            $pat = \Laravel\Sanctum\PersonalAccessToken::findToken($clean);
            if ($pat && $pat->tokenable) return $pat->tokenable;
        }
        return null;
    }

    public function index(Request $request): JsonResponse
    {
        $query = PlatformGame::where('is_master_active', true)->orderBy('sort_order')->orderBy('id');

        if ($request->boolean('in_live')) {
            $query->where('show_in_live_room', true);
        } else {
            $query->where('is_enabled', true);
        }

        if ($request->boolean('featured')) {
            $query->where('is_featured', true);
        }
        if ($request->filled('category') && $request->category !== 'all') {
            $query->where('category', $request->category);
        }
        if ($request->filled('search')) {
            $term = trim((string) $request->search);
            $query->where(fn($q) => $q->where('name', 'LIKE', "%{$term}%")->orWhere('slug', 'LIKE', "%{$term}%"));
        }

        $games = $query->get()->map(fn($g) => $g->toApiPayload())->values();

        return response()->json([
            'status' => true,
            'count'  => $games->count(),
            'data'   => $games,
        ]);
    }

    public function featured(Request $request): JsonResponse
    {
        $games = PlatformGame::where('is_master_active', true)
            ->where('is_enabled', true)
            ->where('is_featured', true)
            ->orderBy('sort_order')
            ->get()
            ->map(fn($g) => $g->toApiPayload())
            ->values();

        return response()->json(['status' => true, 'count' => $games->count(), 'data' => $games]);
    }

    public function categories(): JsonResponse
    {
        $counts = PlatformGame::where('is_master_active', true)
            ->where('is_enabled', true)
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        $labels = [
            'slot'    => ['name' => 'Slots', 'emoji' => '🎰'],
            'lottery' => ['name' => 'Lottery', 'emoji' => '🎯'],
            'crash'   => ['name' => 'Crash & Aero', 'emoji' => '🚀'],
            'card'    => ['name' => 'Card Games', 'emoji' => '🃏'],
            'dice'    => ['name' => 'Dice & Coin', 'emoji' => '🎲'],
        ];

        $list = [];
        foreach ($counts as $cat => $total) {
            $list[] = [
                'key'   => $cat,
                'name'  => $labels[$cat]['name'] ?? ucfirst($cat),
                'emoji' => $labels[$cat]['emoji'] ?? '🎮',
                'count' => (int) $total,
            ];
        }

        return response()->json(['status' => true, 'data' => $list]);
    }

    public function recent(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) return response()->json(['status' => true, 'data' => []]);

        $recentIds = \App\Models\PlatformGameSessionParticipant::where('user_id', $user->id)
            ->join('platform_game_sessions', 'platform_game_sessions.id', '=', 'platform_game_session_participants.session_id')
            ->orderByDesc('platform_game_session_participants.created_at')
            ->pluck('platform_game_sessions.game_id')
            ->unique()
            ->take(8)
            ->values();

        $games = PlatformGame::whereIn('id', $recentIds)
            ->where('is_master_active', true)
            ->where('is_enabled', true)
            ->get()
            ->map(fn($g) => $g->toApiPayload())
            ->values();

        return response()->json(['status' => true, 'count' => $games->count(), 'data' => $games]);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $game = PlatformGame::where('is_master_active', true)
            ->where(fn($q) => $q->where('id', is_numeric($id) ? (int) $id : 0)->orWhere('slug', $id))
            ->first();

        if (!$game || (!$game->is_enabled && !$game->show_in_live_room)) {
            return response()->json(['status' => false, 'message' => 'This game is currently unavailable.'], 404);
        }

        return response()->json(['status' => true, 'data' => $game->toApiPayload()]);
    }

    public function launch(Request $request, string $id): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);

        $inLive = $request->boolean('in_live');
        $game = PlatformGame::where('is_master_active', true)
            ->where(fn($q) => $q->where('id', is_numeric($id) ? (int) $id : 0)->orWhere('slug', $id))
            ->first();

        if (!$game) {
            return response()->json(['status' => false, 'message' => 'Game is inactive or not found.'], 404);
        }
        if ($inLive && !$game->show_in_live_room) {
            return response()->json(['status' => false, 'message' => 'Game is not enabled for Live Rooms.'], 403);
        }
        if (!$inLive && !$game->is_enabled) {
            return response()->json(['status' => false, 'message' => 'Game is not enabled in Flutter Game Center.'], 403);
        }

        // Enforce Admin-configured Daily Play Limit (0 = Unlimited)
        if (($game->daily_play_limit ?? 0) > 0 && !(method_exists($user, 'canAccessAdmin') && $user->canAccessAdmin())) {
            $todayPlays = \App\Models\PlatformGameSession::where('game_id', $game->id)
                ->where('host_id', $user->id)
                ->whereDate('created_at', today())
                ->count();
            if ($todayPlays >= (int) $game->daily_play_limit) {
                return response()->json([
                    'status'  => false,
                    'message' => "Daily play limit ({$game->daily_play_limit}) reached for {$game->name}. Come back tomorrow!",
                ], 429);
            }
        }

        $game->increment('total_plays');

        $session = \App\Models\PlatformGameSession::create([
            'session_uid'      => 'GMS_' . strtoupper(Str::random(12)),
            'game_id'          => $game->id,
            'live_room_id'     => $request->input('live_room_id'),
            'host_id'          => $user->id,
            'gameplay_mode'    => $request->input('gameplay_mode', 'solo'),
            'max_participants' => 1,
            'status'           => 'running',
            'started_at'       => now(),
            'expires_at'       => now()->addHours(2),
        ]);

        \App\Models\PlatformGameSessionParticipant::create([
            'session_id' => $session->id,
            'user_id'    => $user->id,
            'role'       => 'player',
            'status'     => 'playing',
            'joined_at'  => now(),
        ]);

        $xpAwarded = 0;
        if ($game->enable_xp && $game->participation_xp > 0) {
            $credited = \App\Models\UserGameStat::awardXpSafely(
                $user->id,
                $game->id,
                $session->id,
                (int) $game->participation_xp,
                'launch_' . $session->session_uid . '_' . $user->id,
                'participation',
                null,
                false,
                false,
                $request->ip()
            );
            if ($credited) {
                $xpAwarded = (int) $game->participation_xp;
            }
        }

        $signedUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'games.webview-launch',
            now()->addHours(2),
            [
                'slug'        => $game->slug,
                'uid'         => $user->id,
                'session_uid' => $session->session_uid,
                'free_play'   => $game->free_play_mode ? '1' : '0',
            ]
        );

        return response()->json([
            'status'      => true,
            'session_uid' => $session->session_uid,
            'webview_url' => $signedUrl,
            'direct_url'  => $game->effective_launch_url,
            'free_play'   => (bool) $game->free_play_mode,
            'entry_fee'   => 0,
            'xp_awarded'  => $xpAwarded,
            'game'        => $game->toApiPayload(),
        ]);
    }

    /**
     * GET /api/games/my-xp
     * Dedicated User XP Wallet (100% separate from Coin Wallet & Host Gift Earnings).
     */
    public function myXp(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);

        $stat = \App\Models\UserGameStat::firstOrCreate(['user_id' => $user->id], [
            'total_xp'   => 0,
            'game_level' => 1,
            'badges'     => [],
        ]);

        $rank = \App\Models\UserGameStat::where('total_xp', '>', $stat->total_xp)->count() + 1;

        return response()->json([
            'status' => true,
            'data'   => [
                'user_id'           => $user->id,
                'total_xp'          => (int) $stat->total_xp,
                'game_level'        => (int) $stat->game_level,
                'next_level_xp'     => (int) ($stat->game_level * 100),
                'global_rank'       => $rank,
                'games_played'      => (int) $stat->games_played,
                'games_won'         => (int) $stat->games_won,
                'live_games_hosted' => (int) $stat->live_games_hosted,
                'badges'            => $stat->badges ?? [],
                'entry_fee_coins'   => 0,
                'cash_withdrawal'   => false,
            ],
        ]);
    }

    /**
     * GET /api/games/leaderboard
     * Top Free-Entertainment Players ranked by validated XP & Wins.
     */
    public function leaderboard(Request $request): JsonResponse
    {
        $limit = min(50, max(5, (int) $request->query('limit', 25)));
        $rows = \App\Models\UserGameStat::with('user')
            ->orderByDesc('total_xp')
            ->orderByDesc('games_won')
            ->limit($limit)
            ->get()
            ->values()
            ->map(fn($s, $idx) => [
                'rank'              => $idx + 1,
                'user_id'           => $s->user_id,
                'name'              => $s->user?->display_name ?? $s->user?->name ?? ('Player #' . $s->user_id),
                'avatar_url'        => $s->user?->avatar_url,
                'total_xp'          => (int) $s->total_xp,
                'game_level'        => (int) $s->game_level,
                'games_played'      => (int) $s->games_played,
                'games_won'         => (int) $s->games_won,
                'live_games_hosted' => (int) $s->live_games_hosted,
                'badges'            => $s->badges ?? [],
            ]);

        return response()->json([
            'status' => true,
            'count'  => $rows->count(),
            'data'   => $rows,
        ]);
    }

    public function play(Request $request, string $gameKey): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);

        $game = PlatformGame::where('slug', $gameKey)->where('is_enabled', true)->first();
        if (!$game) {
            return response()->json(['status' => false, 'message' => 'This game is currently disabled by Admin.'], 404);
        }

        $minBet = max(1, (int) $game->min_bet_coins);
        $maxBet = max($minBet, (int) $game->max_bet_coins);

        $validated = $request->validate([
            'bet_coins'      => "required|integer|min:{$minBet}|max:{$maxBet}",
            'choice'         => 'nullable|string|max:40',
            'live_stream_id' => 'nullable|integer',
        ]);

        $bet = (int) $validated['bet_coins'];
        $choice = strtolower(trim((string) ($validated['choice'] ?? 'spin')));

        try {
            $result = DB::transaction(function () use ($user, $game, $bet, $choice, $validated) {
                $lockedUser = User::where('id', $user->id)->lockForUpdate()->firstOrFail();
                $wallet = Wallet::where('user_id', $user->id)->lockForUpdate()->first();
                if (!$wallet) {
                    $wallet = Wallet::create(['user_id' => $user->id, 'balance' => (int) ($lockedUser->coins ?? 0), 'earnings' => 0]);
                    $wallet = Wallet::where('user_id', $user->id)->lockForUpdate()->first();
                }

                $currentBalance = (int) $lockedUser->coins;
                if ($currentBalance < $bet) {
                    throw new \RuntimeException("Insufficient Diamond balance. Need {$bet}, Available: {$currentBalance}");
                }

                $lockedUser->decrement('coins', $bet);
                if ($wallet->balance >= $bet) {
                    $wallet->decrement('balance', $bet);
                }

                $rtp = max(10.0, min(98.0, (float) ($game->rtp_percent ?: 92.0)));
                $roll = random_int(1, 10000) / 100.0;
                $winProbability = min(48.0, $rtp * 0.48);

                $multiplier = 0.0;
                $summary = 'Better luck next round!';
                $payload = ['choice' => $choice, 'roll' => $roll];

                if ($roll <= $winProbability) {
                    $tier = random_int(1, 100);
                    if ($tier >= 96) {
                        $multiplier = 5.0;
                        $summary = 'JACKPOT WIN! 5.0x 🎉';
                    } elseif ($tier >= 80) {
                        $multiplier = 3.0;
                        $summary = 'BIG WIN! 3.0x 🔥';
                    } else {
                        $multiplier = 1.9;
                        $summary = 'YOU WON! 1.9x ✨';
                    }
                }

                if ($game->category === 'dice') {
                    $d1 = random_int(1, 6);
                    $d2 = random_int(1, 6);
                    $payload['dice'] = [$d1, $d2];
                    $payload['sum'] = $d1 + $d2;
                } elseif ($game->category === 'slot') {
                    $icons = ['💎', '🍒', '👑', '🔥', '⚡', '7️⃣'];
                    $winIcon = $icons[array_rand($icons)];
                    $payload['reels'] = $multiplier > 0
                        ? [$winIcon, $winIcon, $winIcon]
                        : [$icons[array_rand($icons)], $icons[array_rand($icons)], $icons[array_rand($icons)]];
                } elseif ($game->category === 'lottery') {
                    $colors = ['green', 'red', 'violet'];
                    $payload['winning_color'] = $multiplier > 0 && in_array($choice, $colors, true) ? $choice : $colors[array_rand($colors)];
                    $payload['winning_number'] = random_int(0, 9);
                } elseif ($game->category === 'crash') {
                    $payload['crash_point'] = $multiplier > 0 ? round($multiplier + 0.45, 2) : round(random_int(101, 145) / 100, 2);
                }

                $winCoins = (int) round($bet * $multiplier);
                if ($winCoins > 0) {
                    $lockedUser->increment('coins', $winCoins);
                    $wallet->increment('balance', $winCoins);
                }

                $newBalance = (int) $lockedUser->fresh()->coins;

                $game->increment('total_plays');
                $game->increment('total_bet_coins', $bet);
                if ($winCoins > 0) $game->increment('total_win_coins', $winCoins);

                $round = PlatformGameRound::create([
                    'round_ref'      => 'GM_' . strtoupper(Str::random(10)),
                    'user_id'        => $user->id,
                    'game_key'       => $game->slug,
                    'live_stream_id' => $validated['live_stream_id'] ?? null,
                    'bet_coins'      => $bet,
                    'win_coins'      => $winCoins,
                    'multiplier'     => $multiplier,
                    'result_summary' => $summary,
                    'result_payload' => $payload,
                    'balance_after'  => $newBalance,
                ]);

                return [
                    'round_ref'      => $round->round_ref,
                    'game_key'       => $game->slug,
                    'game_name'      => $game->name,
                    'bet_coins'      => $bet,
                    'win_coins'      => $winCoins,
                    'multiplier'     => $multiplier,
                    'won'            => $winCoins > 0,
                    'result_summary' => $summary,
                    'result_payload' => $payload,
                    'balance_after'  => $newBalance,
                ];
            });

            return response()->json(['status' => true, 'data' => $result]);
        } catch (\Throwable $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function history(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);

        $rounds = PlatformGameRound::with('game:slug,name,icon_emoji')
            ->where('user_id', $user->id)
            ->latest()
            ->limit(40)
            ->get();

        return response()->json(['status' => true, 'data' => $rounds]);
    }
}
