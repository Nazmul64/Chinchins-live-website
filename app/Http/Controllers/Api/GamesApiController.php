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
        $query = PlatformGame::where('is_enabled', true)->orderBy('sort_order')->orderBy('id');

        if ($request->boolean('in_live')) {
            $query->where('show_in_live_room', true);
        }
        if ($request->filled('category') && $request->category !== 'all') {
            $query->where('category', $request->category);
        }

        $games = $query->get()->map(fn($g) => [
            'id'                => $g->id,
            'game_key'          => $g->slug,
            'slug'              => $g->slug,
            'name'              => $g->name,
            'category'          => $g->category,
            'icon_emoji'        => $g->icon_emoji ?: '🎮',
            'banner_gradient'   => $g->banner_gradient,
            'thumbnail_url'     => !empty($g->thumbnail_url)
                ? (str_starts_with($g->thumbnail_url, 'http') ? $g->thumbnail_url : asset($g->thumbnail_url))
                : null,
            'launch_url'        => $g->effective_launch_url,
            'min_bet_coins'     => $g->min_bet_coins,
            'max_bet_coins'     => $g->max_bet_coins,
            'rtp_percentage'    => (float) $g->rtp_percent,
            'show_in_live_room' => (bool) $g->show_in_live_room,
            'is_featured'       => (bool) $g->is_featured,
            'total_plays'       => (int) $g->total_plays,
        ]);

        return response()->json([
            'status' => true,
            'count'  => $games->count(),
            'data'   => $games,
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
