<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PlatformGame;
use App\Models\PlatformGameBet;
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

    /**
     * GET /api/games
     * Returns ONLY Admin-enabled games (optionally filtered by live_room=1 or category).
     */
    public function index(Request $request): JsonResponse
    {
        $query = PlatformGame::where('is_enabled', true)->orderBy('sort_order')->orderBy('id');

        if ($request->boolean('live_room')) {
            $query->where('show_in_live_room', true);
        }
        if ($request->filled('category') && $request->category !== 'all') {
            $query->where('category', $request->category);
        }

        $games = $query->get();

        return response()->json([
            'status' => true,
            'count'  => $games->count(),
            'data'   => $games,
        ]);
    }

    /**
     * GET /api/games/{slug}
     */
    public function show(string $slug): JsonResponse
    {
        $game = PlatformGame::where('slug', $slug)->where('is_enabled', true)->first();
        if (!$game) {
            return response()->json(['status' => false, 'message' => 'Game is not available or disabled by Admin.'], 404);
        }
        return response()->json(['status' => true, 'data' => $game]);
    }

    /**
     * POST /api/games/{slug}/play
     * Atomic server-side game play engine synced directly with User's Diamond/Coin balance.
     */
    public function play(Request $request, string $slug): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);

        $game = PlatformGame::where('slug', $slug)->where('is_enabled', true)->first();
        if (!$game) {
            return response()->json(['status' => false, 'message' => 'This game is currently disabled by Admin.'], 403);
        }

        $validated = $request->validate([
            'bet_coins'      => "required|integer|min:{$game->min_bet_coins}|max:{$game->max_bet_coins}",
            'choice'         => 'nullable|string|max:40',
            'live_stream_id' => 'nullable|string|max:64',
        ]);

        $betCoins = (int) $validated['bet_coins'];

        try {
            $result = DB::transaction(function () use ($user, $game, $betCoins, $validated) {
                $lockedUser = User::where('id', $user->id)->lockForUpdate()->firstOrFail();
                $wallet = Wallet::where('user_id', $lockedUser->id)->lockForUpdate()->first();
                if (!$wallet) {
                    $wallet = Wallet::create(['user_id' => $lockedUser->id, 'balance' => (int) ($lockedUser->coins ?? 0), 'earnings' => 0]);
                }

                $available = max((int) $lockedUser->coins, (int) $wallet->balance);
                if ($available < $betCoins) {
                    throw new \RuntimeException("Insufficient balance. Required: {$betCoins}, Available: {$available}");
                }

                // Deduct bet atomically
                $newBalance = $available - $betCoins;

                // Evaluate RTP-weighted fair outcome based on game category
                $rtp = (float) $game->rtp_percent;
                $winChance = min(65, max(28, (int) round($rtp * 0.48)));
                $isWin = random_int(1, 100) <= $winChance;

                $multipliers = match ($game->category) {
                    'crash'   => [1.5, 2.0, 2.5, 3.0, 5.0, 10.0],
                    'lottery' => [1.9, 2.0, 3.0, 4.5, 9.0],
                    'card'    => [1.8, 2.0, 2.5, 3.0],
                    'arcade'  => [1.6, 2.0, 2.5, 4.0],
                    default   => [1.5, 2.0, 3.0, 5.0, 8.0, 15.0],
                };

                $multiplier = $isWin ? $multipliers[array_rand($multipliers)] : 0.0;
                $winCoins = $isWin ? (int) round($betCoins * $multiplier) : 0;
                $newBalance += $winCoins;

                $lockedUser->update(['coins' => $newBalance]);
                $wallet->update(['balance' => $newBalance]);

                $payload = [
                    'choice'     => $validated['choice'] ?? 'auto',
                    'category'   => $game->category,
                    'outcome'    => $isWin ? "WON {$multiplier}x!" : 'Try Again',
                    'reels'      => $game->category === 'slot'
                        ? ($isWin ? [$game->icon_emoji, $game->icon_emoji, $game->icon_emoji] : ['🍒', '🍋', '⭐'])
                        : null,
                    'dice'       => in_array($game->slug, ['k3', 'under-and-over-7'], true)
                        ? [random_int(1, 6), random_int(1, 6), random_int(1, 6)]
                        : null,
                ];

                $bet = PlatformGameBet::create([
                    'bet_ref'          => 'GM' . strtoupper(Str::random(10)),
                    'game_id'          => $game->id,
                    'user_id'          => $lockedUser->id,
                    'live_stream_id'   => $validated['live_stream_id'] ?? null,
                    'bet_coins'        => $betCoins,
                    'multiplier'       => $multiplier,
                    'win_coins'        => $winCoins,
                    'net_profit_coins' => $winCoins - $betCoins,
                    'result_status'    => $isWin ? 'win' : 'loss',
                    'result_payload'   => $payload,
                    'balance_after'    => $newBalance,
                ]);

                $game->increment('total_plays');
                $game->increment('total_bet_coins', $betCoins);
                if ($winCoins > 0) $game->increment('total_win_coins', $winCoins);

                return $bet;
            });

            return response()->json([
                'status'  => true,
                'message' => $result->result_status === 'win'
                    ? "You won {$result->win_coins} coins ({$result->multiplier}x)!"
                    : 'Better luck next round!',
                'data'    => $result,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * GET /api/games/history/my
     */
    public function myHistory(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);

        $bets = PlatformGameBet::with('game:id,slug,name,icon_emoji,category')
            ->where('user_id', $user->id)
            ->latest()
            ->limit(40)
            ->get();

        return response()->json(['status' => true, 'data' => $bets]);
    }
}
