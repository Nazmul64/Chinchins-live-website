<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CloseFriendRelationship;
use App\Models\RelationshipGoal;
use App\Models\User;
use App\Services\HonorEconomyService;
use App\Services\LiveSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class HonorSocialApiController extends Controller
{
    private function resolveUser(Request $request): ?User
    {
        return $request->user('sanctum') ?? $request->user();
    }

    private function findTargetUser(string $userId): ?User
    {
        return User::where('id', is_numeric($userId) ? (int) $userId : 0)
            ->orWhere('account_id', $userId)
            ->first();
    }

    private function resolveAvatar(?string $raw): string
    {
        if (empty($raw)) return '';
        $clean = str_replace('\\', '/', trim($raw));
        if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
            return $clean;
        }
        return rtrim(request()->getSchemeAndHttpHost(), '/') . '/' . ltrim($clean, '/');
    }

    // =========================================================================
    // 1. HOST EARNINGS DASHBOARD & WITHDRAWALS
    // =========================================================================

    public function hostEarningsSummary(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }

        $wallet = DB::table('creator_earnings_wallets')->where('user_id', $user->id)->first();
        $available = (float) ($wallet->available_rcoins ?? 0);
        $pending = (float) ($wallet->pending_withdrawal_rcoins ?? 0);
        $lifetime = (float) ($wallet->total_lifetime_rcoins ?? 0);
        $withdrawn = (float) ($wallet->total_withdrawn_rcoins ?? 0);
        $giftCount = (int) ($wallet->total_gifts_received ?? 0);

        $daily = (float) DB::table('creator_earnings_ledger')
            ->where('recipient_id', $user->id)
            ->where('entry_type', 'gift_credit')
            ->where('created_at', '>=', now()->startOfDay())
            ->sum('rcoins_amount');

        $weekly = (float) DB::table('creator_earnings_ledger')
            ->where('recipient_id', $user->id)
            ->where('entry_type', 'gift_credit')
            ->where('created_at', '>=', now()->startOfWeek())
            ->sum('rcoins_amount');

        $monthly = (float) DB::table('creator_earnings_ledger')
            ->where('recipient_id', $user->id)
            ->where('entry_type', 'gift_credit')
            ->where('created_at', '>=', now()->startOfMonth())
            ->sum('rcoins_amount');

        return response()->json([
            'status'  => true,
            'success' => true,
            'data'    => [
                'total_gift_earnings' => $lifetime,
                'available_diamonds'  => $available,
                'pending_diamonds'    => $pending,
                'withdrawn_amount'    => $withdrawn,
                'total_gift_count'    => $giftCount,
                'daily_earnings'      => $daily,
                'weekly_earnings'     => $weekly,
                'monthly_earnings'    => $monthly,
                'config'              => [
                    'host_share_percent'     => (float) HonorEconomyService::getSetting('host_gift_share_percent', 70),
                    'platform_share_percent' => (float) HonorEconomyService::getSetting('platform_gift_share_percent', 30),
                    'coin_to_diamond_rate'   => (float) HonorEconomyService::getSetting('coin_to_diamond_rate', 1),
                    'min_withdrawal'         => (int) HonorEconomyService::getSetting('min_host_withdrawal_diamonds', 1000),
                    'max_withdrawal'         => (int) HonorEconomyService::getSetting('max_host_withdrawal_diamonds', 500000),
                ],
            ],
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public function hostEarningsHistory(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }

        $perPage = min(50, max(10, (int) $request->query('per_page', 20)));
        $rows = DB::table('creator_earnings_ledger as l')
            ->leftJoin('users as s', 's.id', '=', 'l.sender_id')
            ->leftJoin('gifts as g', 'g.id', '=', 'l.gift_id')
            ->where('l.recipient_id', $user->id)
            ->orderByDesc('l.id')
            ->select([
                'l.id',
                'l.ledger_ref',
                'l.gift_transaction_id',
                'l.entry_type',
                'l.quantity',
                'l.diamond_value as gift_value',
                'l.commission_percent',
                'l.commission_diamonds as platform_share',
                'l.rcoins_amount as host_share',
                'l.balance_after',
                'l.live_room_id',
                'l.note',
                'l.created_at',
                's.name as sender_name',
                's.account_id as sender_account_id',
                'g.name as gift_name',
            ])
            ->paginate($perPage);

        return response()->json([
            'status'  => true,
            'success' => true,
            'data'    => $rows->items(),
            'meta'    => [
                'current_page' => $rows->currentPage(),
                'last_page'    => $rows->lastPage(),
                'total'        => $rows->total(),
            ],
        ]);
    }

    public function submitHostWithdrawal(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }

        $validated = $request->validate([
            'amount'              => ['required', 'numeric', 'min:1'],
            'payment_method'      => ['required', 'string', 'max:60'],
            'account_number'      => ['required', 'string', 'max:100'],
            'account_holder_name' => ['nullable', 'string', 'max:120'],
        ]);

        $amount = round((float) $validated['amount'], 2);
        $minW = (float) HonorEconomyService::getSetting('min_host_withdrawal_diamonds', 1000);
        $maxW = (float) HonorEconomyService::getSetting('max_host_withdrawal_diamonds', 500000);

        if ($amount < $minW) {
            return response()->json(['status' => false, 'message' => "Minimum withdrawal is " . number_format($minW) . " Diamonds."], 422);
        }
        if ($maxW > 0 && $amount > $maxW) {
            return response()->json(['status' => false, 'message' => "Maximum withdrawal is " . number_format($maxW) . " Diamonds."], 422);
        }

        $res = DB::transaction(function () use ($user, $amount, $validated) {
            $wallet = HonorEconomyService::ensureHostWallet($user->id);
            $available = (float) $wallet->available_rcoins;

            if ($available < $amount) {
                return ['error' => true, 'message' => "Insufficient available Diamonds. Available: " . number_format($available)];
            }

            $newAvailable = round($available - $amount, 2);
            $newPending = round(((float) $wallet->pending_withdrawal_rcoins) + $amount, 2);

            DB::table('creator_earnings_wallets')->where('user_id', $user->id)->update([
                'available_rcoins'          => $newAvailable,
                'pending_withdrawal_rcoins' => $newPending,
                'updated_at'                => now(),
            ]);

            $ref = 'WD-' . strtoupper(Str::random(10));
            $wdId = DB::table('creator_withdrawals')->insertGetId([
                'reference_code'      => $ref,
                'user_id'             => $user->id,
                'rcoins_amount'       => $amount,
                'payout_amount'       => $amount,
                'currency_code'       => 'BDT',
                'payment_method'      => $validated['payment_method'],
                'account_holder_name' => $validated['account_holder_name'] ?: $user->name,
                'account_number'      => $validated['account_number'],
                'status'              => 'pending',
                'created_at'          => now(),
                'updated_at'          => now(),
            ]);

            DB::table('creator_earnings_ledger')->insert([
                'ledger_ref'    => 'WDR-' . strtoupper(Str::random(10)),
                'withdrawal_id' => $wdId,
                'recipient_id'  => $user->id,
                'recipient_role'=> 'host',
                'entry_type'    => 'withdrawal_reserve',
                'diamond_value' => -$amount,
                'rcoins_amount' => -$amount,
                'balance_after' => $newAvailable,
                'note'          => "Withdrawal {$ref} reserved ({$validated['payment_method']})",
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);

            LiveSyncService::bump(['wallet', 'hosts']);

            return [
                'error'               => false,
                'withdrawal_id'       => $wdId,
                'reference_code'      => $ref,
                'available_diamonds'  => $newAvailable,
                'pending_diamonds'    => $newPending,
            ];
        });

        if (!empty($res['error'])) {
            return response()->json(['status' => false, 'message' => $res['message']], 422);
        }

        return response()->json([
            'status'  => true,
            'success' => true,
            'message' => "Withdrawal request {$res['reference_code']} submitted for Admin review!",
            'data'    => $res,
        ]);
    }

    public function hostWithdrawals(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }

        $items = DB::table('creator_withdrawals')
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        return response()->json(['status' => true, 'success' => true, 'data' => $items]);
    }

    // =========================================================================
    // 2. TOP FANS (Daily / Weekly / Monthly / All-Time)
    // =========================================================================

    public function topFans(Request $request, string $userId): JsonResponse
    {
        $host = $this->findTargetUser($userId);
        if (!$host) {
            return response()->json(['status' => false, 'message' => 'User not found'], 404);
        }

        $period = strtolower((string) $request->query('period', 'all_time'));
        $query = DB::table('gift_transactions as gt')
            ->join('users as u', 'u.id', '=', 'gt.sender_id')
            ->where('gt.receiver_id', $host->id)
            ->whereNotIn('gt.status', ['refunded', 'reversed', 'failed', 'cancelled']);

        if ($period === 'daily') {
            $query->where('gt.created_at', '>=', now()->startOfDay());
        } elseif ($period === 'weekly') {
            $query->where('gt.created_at', '>=', now()->startOfWeek());
        } elseif ($period === 'monthly') {
            $query->where('gt.created_at', '>=', now()->startOfMonth());
        }

        $rows = $query
            ->groupBy('gt.sender_id', 'u.name', 'u.account_id', 'u.avatar', 'u.level', 'u.country', 'u.country_code')
            ->select([
                'gt.sender_id as user_id',
                'u.name',
                'u.account_id',
                'u.avatar',
                'u.level',
                'u.country',
                'u.country_code',
                DB::raw('SUM(gt.total_coins) as total_contribution'),
                DB::raw('SUM(gt.quantity) as total_gifts'),
            ])
            ->orderByDesc('total_contribution')
            ->limit(50)
            ->get();

        $ranked = [];
        foreach ($rows as $idx => $r) {
            $svipLevel = 0;
            try {
                if (Schema::hasTable('user_svip_memberships')) {
                    $m = DB::table('user_svip_memberships as m')
                        ->join('svip_levels as l', 'l.id', '=', 'm.svip_level_id')
                        ->where('m.user_id', $r->user_id)
                        ->where('m.current_status', 'active')
                        ->orderByDesc('l.level_number')
                        ->select('l.level_number')
                        ->first();
                    $svipLevel = (int) ($m->level_number ?? 0);
                }
            } catch (\Throwable $e) {}

            $ranked[] = [
                'rank'               => $idx + 1,
                'user_id'            => (int) $r->user_id,
                'name'               => $r->name ?: ('User ' . $r->user_id),
                'account_id'         => $r->account_id ?? (string) $r->user_id,
                'avatar'             => $this->resolveAvatar($r->avatar),
                'level'              => (int) ($r->level ?? 1),
                'svip_level'         => $svipLevel,
                'country'            => $r->country ?: 'Bangladesh',
                'country_code'       => $r->country_code ?: 'BD',
                'total_contribution' => (int) $r->total_contribution,
                'total_gifts'        => (int) $r->total_gifts,
            ];
        }

        // Countdown seconds until current period ends
        $periodEndsAt = match ($period) {
            'daily'   => now()->endOfDay(),
            'monthly' => now()->endOfMonth(),
            default   => now()->endOfWeek(),
        };
        $countdownSeconds = max(0, (int) now()->diffInSeconds($periodEndsAt, false));

        return response()->json([
            'status'            => true,
            'success'           => true,
            'period'            => $period,
            'countdown_seconds' => $countdownSeconds,
            'data'              => $ranked,
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    /**
     * GET /api/v1/close-friends/{id}/intimate-space
     * Returns full Intimate Space data for a Close Friend relationship:
     * Host + Friend info, Days Together, Intimacy Index & Level, Contact stats (Messages, Video mins, Gift mins),
     * Active Events, and Gift Wall between the two users.
     */
    public function intimateSpace(int $id): JsonResponse
    {
        $rel = CloseFriendRelationship::with(['host', 'friend', 'goal'])->find($id);
        if (!$rel) {
            return response()->json(['status' => false, 'message' => 'Relationship not found'], 404);
        }

        $hostId = (int) $rel->host_user_id;
        $friendId = (int) $rel->friend_user_id;
        $daysTogether = max(1, (int) ($rel->created_at ? $rel->created_at->diffInDays(now()) + 1 : 1));

        // Real gift exchange between the pair
        $giftRows = DB::table('gift_transactions as gt')
            ->leftJoin('gifts as g', 'g.id', '=', 'gt.gift_id')
            ->whereNotIn('gt.status', ['refunded', 'reversed', 'failed', 'cancelled'])
            ->where(function ($q) use ($hostId, $friendId) {
                $q->where(fn ($q2) => $q2->where('gt.sender_id', $friendId)->where('gt.receiver_id', $hostId))
                  ->orWhere(fn ($q2) => $q2->where('gt.sender_id', $hostId)->where('gt.receiver_id', $friendId));
            })
            ->groupBy('gt.gift_id', 'g.name', 'g.icon_url', 'g.image', 'g.animation_url', 'g.coins')
            ->select([
                'gt.gift_id',
                'g.name',
                'g.icon_url',
                'g.image',
                'g.animation_url',
                'g.coins as unit_coins',
                DB::raw('SUM(gt.quantity) as total_qty'),
                DB::raw('SUM(gt.total_coins) as total_coins'),
            ])
            ->orderByDesc('total_coins')
            ->get();

        $giftCoinsTotal = (int) $giftRows->sum('total_coins');
        $giftQtyTotal = (int) $giftRows->sum('total_qty');

        // Real message count between pair
        $messageCount = 0;
        try {
            if (Schema::hasTable('messages')) {
                $messageCount = (int) DB::table('messages')
                    ->where(function ($q) use ($hostId, $friendId) {
                        $q->where(fn ($q2) => $q2->where('sender_id', $friendId)->where('receiver_id', $hostId))
                          ->orWhere(fn ($q2) => $q2->where('sender_id', $hostId)->where('receiver_id', $friendId));
                    })
                    ->count();
            }
        } catch (\Throwable $e) {}

        // Real video call minutes between pair
        $videoMinutes = 0;
        try {
            if (Schema::hasTable('call_sessions')) {
                $secs = (int) DB::table('call_sessions')
                    ->where(function ($q) use ($hostId, $friendId) {
                        $q->where(fn ($q2) => $q2->where('caller_id', $friendId)->where('receiver_id', $hostId))
                          ->orWhere(fn ($q2) => $q2->where('caller_id', $hostId)->where('receiver_id', $friendId));
                    })
                    ->sum('duration_seconds');
                $videoMinutes = (int) ceil($secs / 60);
            }
        } catch (\Throwable $e) {}

        $intimacyIndex = ((int) $rel->coins_spent) + $giftCoinsTotal + ($messageCount * 10) + ($videoMinutes * 50);
        $intimacyLevel = max(1, (int) floor($intimacyIndex / 5000) + 1);

        $giftWall = $giftRows->map(function ($g) {
            $rawImg = $g->icon_url ?: ($g->image ?: $g->animation_url);
            return [
                'gift_id'     => (int) $g->gift_id,
                'name'        => $g->name ?: 'Gift',
                'icon_url'    => $this->resolveAvatar($rawImg),
                'unit_coins'  => (int) ($g->unit_coins ?? 0),
                'total_qty'   => (int) $g->total_qty,
                'total_coins' => (int) $g->total_coins,
            ];
        })->values()->all();

        $activeEvents = [
            [
                'title'      => "Became {$rel->relationship_type}",
                'subtitle'   => $rel->gift_name ? "Presented {$rel->gift_name} (💎 " . number_format((int) $rel->coins_spent) . ")" : 'Close Friend Bond Activated',
                'created_at' => $rel->created_at?->diffForHumans() ?? 'Recently',
            ],
        ];

        return response()->json([
            'status'  => true,
            'success' => true,
            'data'    => [
                'id'                => $rel->id,
                'relationship_type' => $rel->relationship_type,
                'gift_name'         => $rel->gift_name,
                'days_together'     => $daysTogether,
                'intimacy_index'    => $intimacyIndex,
                'intimacy_level'    => $intimacyLevel,
                'center_media_url'  => $rel->goal?->center_media_url,
                'center_media_type' => $rel->goal?->center_media_type ?? 'image',
                'gift_media_url'    => $rel->goal?->gift_media_url,
                'gift_media_type'   => $rel->goal?->gift_media_type ?? 'image',
                'host'              => [
                    'id'         => $hostId,
                    'name'       => $rel->host?->name ?: ('User ' . $hostId),
                    'account_id' => $rel->host?->account_id ?? (string) $hostId,
                    'avatar'     => $this->resolveAvatar($rel->host?->avatar),
                ],
                'friend'            => [
                    'id'         => $friendId,
                    'name'       => $rel->friend?->name ?: ('User ' . $friendId),
                    'account_id' => $rel->friend?->account_id ?? (string) $friendId,
                    'avatar'     => $this->resolveAvatar($rel->friend?->avatar),
                ],
                'contact'           => [
                    'message_count' => $messageCount,
                    'video_minutes' => $videoMinutes,
                    'gift_count'    => $giftQtyTotal,
                ],
                'active_events'     => $activeEvents,
                'gift_wall'         => $giftWall,
            ],
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    // =========================================================================
    // 3. CHARM LEVEL & ACHIEVEMENTS
    // =========================================================================

    public function charmLevel(string $userId): JsonResponse
    {
        $target = $this->findTargetUser($userId);
        if (!$target) {
            return response()->json(['status' => false, 'message' => 'User not found'], 404);
        }

        $charm = HonorEconomyService::recalculateCharmLevel($target->id);
        return response()->json(['status' => true, 'success' => true, 'data' => $charm]);
    }

    public function myAchievements(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }

        HonorEconomyService::evaluateAchievements($user->id);

        $defs = DB::table('achievement_definitions')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $userMap = DB::table('user_achievements')
            ->where('user_id', $user->id)
            ->get()
            ->keyBy('achievement_id');

        $list = $defs->map(function ($d) use ($userMap) {
            $ua = $userMap->get($d->id);
            $progress = (int) ($ua->progress_value ?? 0);
            $req = max(1, (int) $d->requirement_value);
            return [
                'id'                => $d->id,
                'code'              => $d->code,
                'name'              => $d->name,
                'description'       => $d->description,
                'icon'              => $d->icon,
                'requirement_type'  => $d->requirement_type,
                'requirement_value' => $req,
                'progress_value'    => $progress,
                'progress_ratio'    => min(1.0, round($progress / $req, 4)),
                'is_unlocked'       => !empty($ua?->unlocked_at),
                'unlocked_at'       => $ua?->unlocked_at,
                'reward_type'       => $d->reward_type,
                'reward_amount'     => (int) $d->reward_amount,
            ];
        })->values()->all();

        return response()->json(['status' => true, 'success' => true, 'data' => $list]);
    }

    // =========================================================================
    // 4. MUTUAL-CONSENT CLOSE FRIENDS & RELATIONSHIPS
    // =========================================================================

    public function pendingInvitations(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }

        // Auto-expire overdue pending invitations
        CloseFriendRelationship::where('status', 'pending')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->update(['status' => 'expired']);

        $incoming = CloseFriendRelationship::with('friend')
            ->where('host_user_id', $user->id)
            ->where('status', 'pending')
            ->orderByDesc('id')
            ->get()
            ->map(fn ($r) => [
                'id'                => $r->id,
                'relationship_type' => $r->relationship_type,
                'gift_name'         => $r->gift_name,
                'coins_spent'       => (int) $r->coins_spent,
                'slot_index'        => (int) $r->slot_index,
                'sender_id'         => $r->friend_user_id,
                'sender_name'       => $r->friend?->name ?: ('User ' . $r->friend_user_id),
                'sender_avatar'     => $this->resolveAvatar($r->friend?->avatar),
                'expires_at'        => $r->expires_at,
                'created_at'        => $r->created_at?->toIso8601String(),
            ])->values()->all();

        $outgoing = CloseFriendRelationship::with('host')
            ->where('friend_user_id', $user->id)
            ->where('status', 'pending')
            ->orderByDesc('id')
            ->get()
            ->map(fn ($r) => [
                'id'                => $r->id,
                'relationship_type' => $r->relationship_type,
                'host_id'           => $r->host_user_id,
                'host_name'         => $r->host?->name ?: ('User ' . $r->host_user_id),
                'host_avatar'       => $this->resolveAvatar($r->host?->avatar),
                'expires_at'        => $r->expires_at,
                'created_at'        => $r->created_at?->toIso8601String(),
            ])->values()->all();

        return response()->json([
            'status'   => true,
            'success'  => true,
            'incoming' => $incoming,
            'outgoing' => $outgoing,
        ]);
    }

    public function sendMutualInvite(Request $request): JsonResponse
    {
        $sender = $this->resolveUser($request);
        if (!$sender) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }

        $validated = $request->validate([
            'target_user_id'       => ['required', 'string'],
            'relationship_goal_id' => ['nullable', 'integer'],
            'relationship_type'    => ['nullable', 'string', 'max:60'],
            'slot_index'           => ['nullable', 'integer', 'min:0', 'max:10'],
        ]);

        $host = $this->findTargetUser($validated['target_user_id']);
        if (!$host) {
            return response()->json(['status' => false, 'message' => 'Target user not found'], 404);
        }
        if ($host->id === $sender->id) {
            return response()->json(['status' => false, 'message' => 'You cannot invite yourself.'], 422);
        }

        $maxSlots = max(1, (int) HonorEconomyService::getSetting('close_friends_max_slots', 3));
        $dailyLimit = max(1, (int) HonorEconomyService::getSetting('close_friends_daily_limit', 10));
        $expireHours = max(1, (int) HonorEconomyService::getSetting('close_friends_invite_expire_hours', 48));

        $todayCount = CloseFriendRelationship::where('friend_user_id', $sender->id)
            ->where('created_at', '>=', now()->startOfDay())
            ->count();
        if ($todayCount >= $dailyLimit) {
            return response()->json(['status' => false, 'message' => "Daily invitation limit ({$dailyLimit}) reached."], 422);
        }

        $duplicate = CloseFriendRelationship::where('host_user_id', $host->id)
            ->where('friend_user_id', $sender->id)
            ->whereIn('status', ['pending', 'active'])
            ->exists();
        if ($duplicate) {
            return response()->json(['status' => false, 'message' => 'An active or pending invitation already exists with this user.'], 422);
        }

        $goal = !empty($validated['relationship_goal_id'])
            ? RelationshipGoal::where('is_active', true)->find($validated['relationship_goal_id'])
            : (!empty($validated['relationship_type'])
                ? RelationshipGoal::where('is_active', true)->whereRaw('LOWER(title) = ?', [strtolower($validated['relationship_type'])])->first()
                : null);

        $coinCost = $goal
            ? (int) ($goal->coin_cost ?? 0)
            : (int) HonorEconomyService::getSetting('close_friends_invite_cost', 0);

        $relType = $goal?->title ?? ($validated['relationship_type'] ?? 'Close Friend');
        $giftName = $goal?->gift_name ?: ($relType . ' Invite');

        $res = DB::transaction(function () use ($sender, $host, $goal, $coinCost, $relType, $giftName, $maxSlots, $expireHours, $validated) {
            $freshSender = User::where('id', $sender->id)->lockForUpdate()->firstOrFail();
            if ($coinCost > 0 && ((int) $freshSender->coins) < $coinCost) {
                return ['error' => true, 'message' => 'Insufficient Coins! Need ' . number_format($coinCost) . ', Available: ' . number_format((int) $freshSender->coins)];
            }

            $usedSlots = CloseFriendRelationship::where('host_user_id', $host->id)
                ->whereIn('status', ['active', 'pending'])
                ->lockForUpdate()
                ->pluck('slot_index')
                ->all();

            $slotIndex = isset($validated['slot_index']) ? (int) $validated['slot_index'] : null;
            if ($slotIndex === null || in_array($slotIndex, $usedSlots, true) || $slotIndex >= $maxSlots) {
                $slotIndex = null;
                for ($i = 0; $i < $maxSlots; $i++) {
                    if (!in_array($i, $usedSlots, true)) {
                        $slotIndex = $i;
                        break;
                    }
                }
            }
            if ($slotIndex === null) {
                return ['error' => true, 'message' => "All {$maxSlots} slots are currently full or pending."];
            }

            if ($coinCost > 0) {
                $newCoins = ((int) $freshSender->coins) - $coinCost;
                $freshSender->coins = $newCoins;
                $freshSender->save();

                if (Schema::hasTable('wallets')) {
                    DB::table('wallets')->where('user_id', $freshSender->id)->update(['balance' => $newCoins, 'updated_at' => now()]);
                }
                if (Schema::hasTable('coin_transactions')) {
                    DB::table('coin_transactions')->insert([
                        'user_id'       => $freshSender->id,
                        'type'          => 'relationship_invite_payment',
                        'amount'        => -$coinCost,
                        'balance_after' => $newCoins,
                        'description'   => "Relationship Invite ({$relType}) to {$host->name}",
                        'reference_id'  => 'REL-' . strtoupper(Str::random(8)),
                        'created_at'    => now(),
                        'updated_at'    => now(),
                    ]);
                }
            }

            $invite = CloseFriendRelationship::updateOrCreate(
                ['host_user_id' => $host->id, 'slot_index' => $slotIndex],
                [
                    'friend_user_id'       => $freshSender->id,
                    'relationship_goal_id' => $goal?->id,
                    'relationship_type'    => $relType,
                    'gift_name'            => $giftName,
                    'coins_spent'          => $coinCost,
                    'status'               => 'pending',
                    'expires_at'           => now()->addHours($expireHours),
                    'responded_at'         => null,
                    'terminated_at'        => null,
                ]
            );

            LiveSyncService::bump(['hosts', 'wallet']);

            return ['error' => false, 'invite' => $invite, 'remaining_coins' => (int) $freshSender->coins];
        });

        if (!empty($res['error'])) {
            return response()->json(['status' => false, 'message' => $res['message']], 422);
        }

        return response()->json([
            'status'          => true,
            'success'         => true,
            'message'         => "Invitation sent to {$host->name}! Waiting for their acceptance.",
            'data'            => $res['invite'],
            'remaining_coins' => $res['remaining_coins'],
        ]);
    }

    public function respondInvite(Request $request, int $id, string $decision): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }

        $res = DB::transaction(function () use ($user, $id, $decision) {
            $invite = CloseFriendRelationship::where('id', $id)->lockForUpdate()->first();
            if (!$invite) {
                return ['error' => true, 'code' => 404, 'message' => 'Invitation not found'];
            }
            if ((int) $invite->host_user_id !== (int) $user->id) {
                return ['error' => true, 'code' => 403, 'message' => 'Not authorized to respond to this invitation'];
            }
            if ($invite->status !== 'pending') {
                return ['error' => true, 'code' => 422, 'message' => "Invitation is already {$invite->status}"];
            }

            if ($decision === 'reject') {
                $invite->status = 'rejected';
                $invite->responded_at = now();
                $invite->save();
                LiveSyncService::bump(['hosts']);
                return ['error' => false, 'message' => 'Invitation rejected.', 'invite' => $invite];
            }

            // Accept -> Mutual Consent Activated!
            $invite->status = 'active';
            $invite->responded_at = now();

            // Optional separate Invitation Reward Ledger (strictly separate from payment!)
            $rewardEnabled = (bool) ((int) HonorEconomyService::getSetting('close_friends_reward_enabled', 0));
            if ($rewardEnabled && empty($invite->reward_ledger_ref)) {
                $recipientRule = strtolower((string) HonorEconomyService::getSetting('close_friends_reward_recipient', 'receiver'));
                $senderRew = (int) HonorEconomyService::getSetting('close_friends_sender_reward', 0);
                $receiverRew = (int) HonorEconomyService::getSetting('close_friends_receiver_reward', 0);
                $rewRef = 'CFR-' . strtoupper(Str::random(8));

                if (in_array($recipientRule, ['sender', 'both'], true) && $senderRew > 0) {
                    $sUser = User::where('id', $invite->friend_user_id)->lockForUpdate()->first();
                    if ($sUser) {
                        $sUser->coins = ((int) $sUser->coins) + $senderRew;
                        $sUser->save();
                        DB::table('coin_transactions')->insert([
                            'user_id'       => $sUser->id,
                            'type'          => 'close_friend_reward',
                            'amount'        => $senderRew,
                            'balance_after' => (int) $sUser->coins,
                            'description'   => "Close Friend Acceptance Reward ({$rewRef})",
                            'reference_id'  => $rewRef,
                            'created_at'    => now(),
                            'updated_at'    => now(),
                        ]);
                    }
                }

                if (in_array($recipientRule, ['receiver', 'both'], true) && $receiverRew > 0) {
                    $rUser = User::where('id', $invite->host_user_id)->lockForUpdate()->first();
                    if ($rUser) {
                        $rUser->coins = ((int) $rUser->coins) + $receiverRew;
                        $rUser->save();
                        DB::table('coin_transactions')->insert([
                            'user_id'       => $rUser->id,
                            'type'          => 'close_friend_reward',
                            'amount'        => $receiverRew,
                            'balance_after' => (int) $rUser->coins,
                            'description'   => "Close Friend Acceptance Reward ({$rewRef})",
                            'reference_id'  => $rewRef,
                            'created_at'    => now(),
                            'updated_at'    => now(),
                        ]);
                    }
                }

                $invite->reward_ledger_ref = $rewRef;
            }

            $invite->save();

            HonorEconomyService::evaluateAchievements((int) $invite->host_user_id);
            HonorEconomyService::evaluateAchievements((int) $invite->friend_user_id);
            LiveSyncService::bump(['hosts', 'wallet']);

            return ['error' => false, 'message' => "Relationship ({$invite->relationship_type}) is now Active!", 'invite' => $invite];
        });

        if (!empty($res['error'])) {
            return response()->json(['status' => false, 'message' => $res['message']], $res['code'] ?? 422);
        }

        return response()->json(['status' => true, 'success' => true, 'message' => $res['message'], 'data' => $res['invite']]);
    }

    public function acceptInvite(Request $request, int $id): JsonResponse
    {
        return $this->respondInvite($request, $id, 'accept');
    }

    public function rejectInvite(Request $request, int $id): JsonResponse
    {
        return $this->respondInvite($request, $id, 'reject');
    }

    public function terminateRelationship(Request $request, int $id): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }

        $rel = CloseFriendRelationship::find($id);
        if (!$rel) {
            return response()->json(['status' => false, 'message' => 'Relationship not found'], 404);
        }
        if ((int) $rel->host_user_id !== (int) $user->id && (int) $rel->friend_user_id !== (int) $user->id) {
            return response()->json(['status' => false, 'message' => 'Not authorized'], 403);
        }

        $rel->status = 'terminated';
        $rel->terminated_at = now();
        $rel->save();

        LiveSyncService::bump(['hosts']);

        return response()->json(['status' => true, 'success' => true, 'message' => 'Relationship terminated. History preserved.']);
    }
}
