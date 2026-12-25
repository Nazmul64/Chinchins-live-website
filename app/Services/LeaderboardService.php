<?php

namespace App\Services;

use App\Models\LeaderboardAuditLog;
use App\Models\LeaderboardCategory;
use App\Models\LeaderboardRankMedal;
use App\Models\LeaderboardResult;
use App\Models\LeaderboardReward;
use App\Models\LeaderboardRewardClaim;
use App\Models\LeaderboardScore;
use App\Models\LeaderboardTransaction;
use App\Models\PeriodRankBadge;
use App\Models\SvipMembership;
use App\Models\SvipPackage;
use App\Models\User;
use App\Models\Wallet;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LeaderboardService
{
    public const TIMEZONE = 'Asia/Dhaka';
    public const CATEGORIES = ['svip', 'rich', 'charm'];
    public const PERIODS = ['daily', 'weekly', 'monthly'];

    /**
     * Compute period boundaries in Asia/Dhaka, returned as UTC Carbon instances
     * for DB storage plus the Dhaka ISO-8601 period_end for client countdowns.
     */
    public function getPeriodBounds(string $periodType, ?Carbon $reference = null): array
    {
        $nowDhaka = ($reference ? $reference->copy() : Carbon::now())->setTimezone(self::TIMEZONE);

        if ($periodType === 'weekly') {
            $startDhaka = $nowDhaka->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();
            $endDhaka = $startDhaka->copy()->addWeek();
            $label = 'This Week';
        } elseif ($periodType === 'monthly') {
            $startDhaka = $nowDhaka->copy()->startOfMonth()->startOfDay();
            $endDhaka = $startDhaka->copy()->addMonth();
            $label = $nowDhaka->format('F Y');
        } else {
            $periodType = 'daily';
            $startDhaka = $nowDhaka->copy()->startOfDay();
            $endDhaka = $startDhaka->copy()->addDay();
            $label = 'Today';
        }

        return [
            'period_type'   => $periodType,
            'period_label'  => $label,
            'start_utc'     => $startDhaka->copy()->utc(),
            'end_utc'       => $endDhaka->copy()->utc(),
            'start_dhaka'   => $startDhaka,
            'end_dhaka'     => $endDhaka,
            'period_end_iso' => $endDhaka->toIso8601String(),
            'countdown'     => max(0, (int) $nowDhaka->diffInSeconds($endDhaka, false)),
        ];
    }

    /**
     * Previous completed period boundaries (for finalization / yesterday / last week / last month).
     */
    public function getPreviousPeriodBounds(string $periodType, ?Carbon $reference = null): array
    {
        $nowDhaka = ($reference ? $reference->copy() : Carbon::now())->setTimezone(self::TIMEZONE);
        if ($periodType === 'weekly') {
            $ref = $nowDhaka->copy()->subWeek();
        } elseif ($periodType === 'monthly') {
            $ref = $nowDhaka->copy()->subMonth();
        } else {
            $ref = $nowDhaka->copy()->subDay();
        }

        return $this->getPeriodBounds($periodType, $ref);
    }

    /**
     * Record a successful Gift transaction into BOTH Rich (sender) and Charm (receiver).
     * Strictly enforces: no self-gift score, idempotency per transaction ID.
     */
    public function recordGiftTransaction(int $transactionId, int $senderId, int $receiverId, float $diamondPrice, array $meta = []): void
    {
        if ($diamondPrice <= 0 || $senderId <= 0 || $receiverId <= 0) {
            return;
        }
        // Business Rule: Self-gifting MUST NOT increase Rich or Charm score
        if ($senderId === $receiverId) {
            return;
        }

        $this->addScore(
            userId: $senderId,
            category: 'rich',
            score: $diamondPrice,
            sourceType: 'gift_sent',
            sourceId: $transactionId,
            idempotencyKey: "gift_rich_{$transactionId}",
            meta: array_merge($meta, ['receiver_id' => $receiverId])
        );

        $this->addScore(
            userId: $receiverId,
            category: 'charm',
            score: $diamondPrice,
            sourceType: 'gift_received',
            sourceId: $transactionId,
            idempotencyKey: "gift_charm_{$transactionId}",
            meta: array_merge($meta, ['sender_id' => $senderId])
        );
    }

    /**
     * Add score to a user across Daily, Weekly, and Monthly periods atomically & idempotently.
     */
    public function addScore(
        int $userId,
        string $category,
        float $score,
        string $sourceType = 'system',
        ?int $sourceId = null,
        ?string $idempotencyKey = null,
        array $meta = []
    ): bool {
        $category = strtolower($category);
        if (!in_array($category, self::CATEGORIES, true) || $score <= 0 || $userId <= 0) {
            return false;
        }

        $key = $idempotencyKey ?: "{$sourceType}_{$category}_{$userId}_" . ($sourceId ?? uniqid('', true));

        return DB::transaction(function () use ($userId, $category, $score, $sourceType, $sourceId, $key, $meta) {
            // Idempotency guard: never count the same transaction twice
            if (LeaderboardTransaction::where('idempotency_key', $key)->exists()) {
                return false;
            }

            LeaderboardTransaction::create([
                'user_id'         => $userId,
                'category'        => $category,
                'source_type'     => $sourceType,
                'source_id'       => $sourceId,
                'idempotency_key' => $key,
                'score'           => $score,
                'period_type'     => 'all',
                'meta'            => $meta,
                'created_at'      => now(),
            ]);

            $now = Carbon::now();
            foreach (self::PERIODS as $periodType) {
                $bounds = $this->getPeriodBounds($periodType, $now);

                $row = LeaderboardScore::where('user_id', $userId)
                    ->where('category', $category)
                    ->where('period_type', $periodType)
                    ->where('period_start', $bounds['start_utc'])
                    ->lockForUpdate()
                    ->first();

                if ($row) {
                    $row->total_score = (float) $row->total_score + $score;
                    $row->save();
                } else {
                    LeaderboardScore::create([
                        'user_id'      => $userId,
                        'category'     => $category,
                        'period_type'  => $periodType,
                        'period_start' => $bounds['start_utc'],
                        'period_end'   => $bounds['end_utc'],
                        'total_score'  => $score,
                    ]);
                }

                Cache::forget("lb_cache_{$category}_{$periodType}_p1");
            }

            return true;
        });
    }

    /**
     * Reverse score (for refunds or admin deductions).
     */
    public function reverseScore(
        int $userId,
        string $category,
        float $score,
        string $sourceType = 'gift_refund',
        ?int $sourceId = null,
        ?string $idempotencyKey = null,
        array $meta = []
    ): bool {
        $category = strtolower($category);
        if (!in_array($category, self::CATEGORIES, true) || $score <= 0 || $userId <= 0) {
            return false;
        }

        $key = $idempotencyKey ?: "rev_{$sourceType}_{$category}_{$userId}_" . ($sourceId ?? uniqid('', true));

        return DB::transaction(function () use ($userId, $category, $score, $sourceType, $sourceId, $key, $meta) {
            if (LeaderboardTransaction::where('idempotency_key', $key)->exists()) {
                return false;
            }

            LeaderboardTransaction::create([
                'user_id'         => $userId,
                'category'        => $category,
                'source_type'     => $sourceType,
                'source_id'       => $sourceId,
                'idempotency_key' => $key,
                'score'           => -$score,
                'period_type'     => 'all',
                'meta'            => $meta,
                'created_at'      => now(),
            ]);

            $now = Carbon::now();
            foreach (self::PERIODS as $periodType) {
                $bounds = $this->getPeriodBounds($periodType, $now);

                $row = LeaderboardScore::where('user_id', $userId)
                    ->where('category', $category)
                    ->where('period_type', $periodType)
                    ->where('period_start', $bounds['start_utc'])
                    ->lockForUpdate()
                    ->first();

                if ($row) {
                    $row->total_score = max(0, (float) $row->total_score - $score);
                    $row->save();
                }

                Cache::forget("lb_cache_{$category}_{$periodType}_p1");
            }

            return true;
        });
    }

    /**
     * Fetch paginated leaderboard rankings + authenticated user's position & distance.
     */
    public function getLeaderboardData(
        string $category = 'rich',
        string $periodType = 'daily',
        int $page = 1,
        int $perPage = 50,
        ?int $currentUserId = null
    ): array {
        $category = in_array(strtolower($category), self::CATEGORIES, true) ? strtolower($category) : 'rich';
        $periodType = in_array(strtolower($periodType), self::PERIODS, true) ? strtolower($periodType) : 'daily';
        $page = max(1, $page);
        $perPage = min(max(10, $perPage), 100);

        $catConfig = LeaderboardCategory::where('name', $category)->first();
        $excludeBlocked = $catConfig ? (bool) $catConfig->exclude_blocked_users : true;
        $scoreUnit = $category === 'svip' ? 'SVIP Points' : 'Diamonds';

        $bounds = $this->getPeriodBounds($periodType);

        // Fetch configured badges & rewards for this category + period
        $badgeQueryCat = ($category === 'charm') ? 'charm' : 'rich';
        $configuredBadges = PeriodRankBadge::where('is_active', true)
            ->where('period_type', $periodType)
            ->where('category', $badgeQueryCat)
            ->get()
            ->keyBy('rank_position');

        $rewards = LeaderboardReward::where('category', $category)
            ->where('period_type', $periodType)
            ->where('status', true)
            ->orderBy('rank_from')
            ->get();

        // Dynamic Admin-managed Rank Medals (Ranks 1..25+)
        $rankMedals = LeaderboardRankMedal::where('is_active', true)
            ->orderBy('rank_position')
            ->get()
            ->keyBy('rank_position');

        // Build base query ordered by total_score DESC, updated_at ASC (tie-breaker: earlier achiever wins)
        $baseQuery = LeaderboardScore::query()
            ->join('users', 'users.id', '=', 'leaderboard_scores.user_id')
            ->where('leaderboard_scores.category', $category)
            ->where('leaderboard_scores.period_type', $periodType)
            ->where('leaderboard_scores.period_start', $bounds['start_utc'])
            ->where('leaderboard_scores.total_score', '>', 0);

        if ($excludeBlocked) {
            $baseQuery->where('users.is_active', true)->where('users.is_locked', false);
        }

        $totalCount = (clone $baseQuery)->count();

        $rows = (clone $baseQuery)
            ->select(
                'leaderboard_scores.user_id',
                'leaderboard_scores.total_score',
                'leaderboard_scores.updated_at'
            )
            ->orderByDesc('leaderboard_scores.total_score')
            ->orderBy('leaderboard_scores.updated_at', 'asc')
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->get();

        // Load users + active SVIP memberships in batch
        $userIds = $rows->pluck('user_id')->unique()->values()->all();
        $usersMap = User::whereIn('id', $userIds)->get()->keyBy('id');
        $activeSvipMap = $this->getActiveSvipMap($userIds);

        $rankings = [];
        $rank = (($page - 1) * $perPage) + 1;

        foreach ($rows as $row) {
            $u = $usersMap->get($row->user_id);
            if (!$u) {
                continue;
            }
            $score = (int) round((float) $row->total_score);
            $rankings[] = $this->formatRankingEntry(
                rank: $rank,
                user: $u,
                score: $score,
                scoreUnit: $scoreUnit,
                badgeConfig: $configuredBadges->get($rank),
                svipMembership: $activeSvipMap->get($u->id),
                reward: $this->matchRewardForRank($rewards, $rank),
                rankMedalUrl: $rankMedals->get($rank)?->image_url
            );
            $rank++;
        }

        // On page 1, include real active registered users (score 0 if no transactions yet in this period)
        // so SVIP / Rich / Charm tabs always show real app members (e.g. Admin, Ruma, Nazmul) instead of blank screen
        if ($page === 1 && count($rankings) < 20) {
            $existingIds = array_map(fn ($r) => $r['user_id'], $rankings);
            $needed = 20 - count($rankings);

            $extraUsersQuery = User::query()
                ->whereNotIn('id', $existingIds);

            if ($excludeBlocked) {
                $extraUsersQuery->where('is_active', true)->where('is_locked', false);
            }

            $extraUsers = $extraUsersQuery
                ->orderByDesc('coins')
                ->orderBy('id', 'asc')
                ->limit($needed)
                ->get();

            $extraSvipMap = $this->getActiveSvipMap($extraUsers->pluck('id')->all());

            foreach ($extraUsers as $u) {
                // For Rich/Charm/SVIP, real score in this period is 0 until they gift or activate SVIP
                $rankings[] = $this->formatRankingEntry(
                    rank: $rank,
                    user: $u,
                    score: 0,
                    scoreUnit: $scoreUnit,
                    badgeConfig: $configuredBadges->get($rank),
                    svipMembership: $extraSvipMap->get($u->id),
                    reward: $this->matchRewardForRank($rewards, $rank),
                    rankMedalUrl: $rankMedals->get($rank)?->image_url
                );
                $rank++;
            }
            $totalCount = max($totalCount, count($rankings));
        }

        // Compute current user's exact rank & distance to next rank
        $myRank = $this->calculateMyRank($currentUserId, $category, $periodType, $bounds, $excludeBlocked, $scoreUnit);

        return [
            'status'      => true,
            'success'     => true,
            'category'    => $category,
            'period'      => $periodType,
            'period_end'  => $bounds['period_end_iso'],
            'countdown'   => $bounds['countdown'],
            'score_unit'  => $scoreUnit,
            'meta'        => [
                'category'          => $category,
                'period'            => $periodType,
                'period_label'      => $bounds['period_label'],
                'period_end'        => $bounds['period_end_iso'],
                'countdown_seconds' => $bounds['countdown'],
                'countdown_human'   => $this->formatCountdown($bounds['countdown']),
                'score_unit'        => $scoreUnit,
                'total_ranked'      => $totalCount,
                'page'              => $page,
                'per_page'          => $perPage,
                'has_more'          => ($page * $perPage) < $totalCount,
                'timezone'          => self::TIMEZONE,
            ],
            'my_rank'     => $myRank,
            'leaderboard' => $rankings,
            'rankings'    => $rankings, // backwards-compatible alias for existing Flutter code
            'rewards'     => $rewards->values()->all(),
        ];
    }

    /**
     * Calculate authenticated user's exact rank & distance to next rank.
     */
    public function calculateMyRank(
        ?int $userId,
        string $category,
        string $periodType,
        array $bounds,
        bool $excludeBlocked,
        string $scoreUnit
    ): array {
        $unitEmoji = $category === 'svip' ? '👑' : '💎';
        $user = $userId ? User::find($userId) : null;

        $myScoreRow = $userId ? LeaderboardScore::where('user_id', $userId)
            ->where('category', $category)
            ->where('period_type', $periodType)
            ->where('period_start', $bounds['start_utc'])
            ->first() : null;

        $myScore = $myScoreRow ? (int) round((float) $myScoreRow->total_score) : 0;

        // Find top #1 score for reference when unranked
        $topQuery = LeaderboardScore::query()
            ->join('users', 'users.id', '=', 'leaderboard_scores.user_id')
            ->where('leaderboard_scores.category', $category)
            ->where('leaderboard_scores.period_type', $periodType)
            ->where('leaderboard_scores.period_start', $bounds['start_utc'])
            ->where('leaderboard_scores.total_score', '>', 0);

        if ($excludeBlocked) {
            $topQuery->where('users.is_active', true)->where('users.is_locked', false);
        }

        if ($myScore <= 0 || !$myScoreRow) {
            $topOne = (clone $topQuery)->orderByDesc('leaderboard_scores.total_score')->first(['leaderboard_scores.total_score']);
            $targetScore = $topOne ? (int) round((float) $topOne->total_score) : 100;
            $distance = max(1, $targetScore);

            return [
                'is_ranked'          => false,
                'is_rank_one'        => false,
                'rank'               => null,
                'next_rank'          => 1,
                'score'              => 0,
                'consume'            => 0,
                'consume_formatted'  => '0',
                'next_rank_score'    => $targetScore,
                'distance'           => $distance,
                'distance_from_rank' => $distance,
                'distance_formatted' => self::formatNumber($distance),
                'score_unit'         => $scoreUnit,
                'name'               => $user?->display_name ?? $user?->name ?? 'You',
                'avatar'             => $user?->avatar_url,
                'level'              => $user?->display_level ?? 'Lv.1',
                'country_flag'       => $user?->country_flag ?? '🇧🇩',
                'label'              => 'Distance from rank 1: ' . number_format($distance) . ' ' . $scoreUnit,
                'unit_emoji'         => $unitEmoji,
            ];
        }

        // Count how many users are strictly ahead of me (higher score OR equal score with earlier updated_at)
        $aheadCount = (clone $topQuery)
            ->where(function ($q) use ($myScoreRow) {
                $q->where('leaderboard_scores.total_score', '>', $myScoreRow->total_score)
                    ->orWhere(function ($q2) use ($myScoreRow) {
                        $q2->where('leaderboard_scores.total_score', '=', $myScoreRow->total_score)
                            ->where('leaderboard_scores.updated_at', '<', $myScoreRow->updated_at);
                    });
            })
            ->count();

        $myRank = $aheadCount + 1;

        if ($myRank === 1) {
            return [
                'is_ranked'          => true,
                'is_rank_one'        => true,
                'rank'               => 1,
                'next_rank'          => 1,
                'score'              => $myScore,
                'consume'            => $myScore,
                'consume_formatted'  => self::formatNumber($myScore),
                'next_rank_score'    => $myScore,
                'distance'           => 0,
                'distance_from_rank' => 0,
                'distance_formatted' => '0',
                'score_unit'         => $scoreUnit,
                'name'               => $user?->display_name ?? $user?->name ?? 'You',
                'avatar'             => $user?->avatar_url,
                'level'              => $user?->display_level ?? 'Lv.1',
                'country_flag'       => $user?->country_flag ?? '🇧🇩',
                'label'              => 'You are Rank #1',
                'unit_emoji'         => $unitEmoji,
            ];
        }

        // Fetch the user immediately above me (rank = myRank - 1)
        $aboveRow = (clone $topQuery)
            ->orderByDesc('leaderboard_scores.total_score')
            ->orderBy('leaderboard_scores.updated_at', 'asc')
            ->offset($myRank - 2)
            ->limit(1)
            ->first(['leaderboard_scores.total_score']);

        $nextRankScore = $aboveRow ? (int) round((float) $aboveRow->total_score) : $myScore;
        $distance = max(0, $nextRankScore - $myScore);
        $targetRank = $myRank - 1;

        return [
            'is_ranked'          => true,
            'is_rank_one'        => false,
            'rank'               => $myRank,
            'next_rank'          => $targetRank,
            'score'              => $myScore,
            'consume'            => $myScore,
            'consume_formatted'  => self::formatNumber($myScore),
            'next_rank_score'    => $nextRankScore,
            'distance'           => $distance,
            'distance_from_rank' => $distance,
            'distance_formatted' => self::formatNumber($distance),
            'score_unit'         => $scoreUnit,
            'name'               => $user?->display_name ?? $user?->name ?? 'You',
            'avatar'             => $user?->avatar_url,
            'level'              => $user?->display_level ?? 'Lv.1',
            'country_flag'       => $user?->country_flag ?? '🇧🇩',
            'label'              => "Distance from rank {$targetRank}: " . number_format($distance) . ' ' . $scoreUnit,
            'unit_emoji'         => $unitEmoji,
        ];
    }

    /**
     * Purchase or upgrade an SVIP Package using user's Diamond Wallet.
     * Awards SVIP Points to the SVIP Leaderboard atomically.
     */
    public function purchaseSvipPackage(User $user, int $packageId): array
    {
        $package = SvipPackage::where('status', true)->findOrFail($packageId);
        $price = (float) $package->price;

        return DB::transaction(function () use ($user, $package, $price) {
            $wallet = Wallet::where('user_id', $user->id)->lockForUpdate()->first();
            if (!$wallet) {
                $wallet = Wallet::create([
                    'user_id'  => $user->id,
                    'balance'  => (int) ($user->coins ?? 0),
                    'earnings' => 0,
                ]);
                $wallet = Wallet::where('user_id', $user->id)->lockForUpdate()->first();
            }

            if ($wallet->balance < $price) {
                throw ValidationException::withMessages([
                    'balance' => ["Insufficient Diamonds. Required: {$price}, Available: {$wallet->balance}"],
                ]);
            }

            // Deduct Diamonds
            if ($price > 0) {
                $wallet->decrement('balance', (int) $price);
                $user->decrement('coins', (int) $price);
            }

            // Mark previous active memberships as upgraded
            $existingActive = SvipMembership::where('user_id', $user->id)
                ->where('membership_status', 'active')
                ->where('expire_at', '>', now())
                ->get();

            $sourceType = $existingActive->isNotEmpty() ? 'svip_upgrade' : 'svip_purchase';
            foreach ($existingActive as $old) {
                $old->update(['membership_status' => 'upgraded']);
            }

            $startAt = now();
            $expireAt = now()->addDays(max(1, (int) $package->duration_days));

            $membership = SvipMembership::create([
                'user_id'             => $user->id,
                'package_id'          => $package->id,
                'svip_level'          => $package->svip_level,
                'svip_points_awarded' => $package->svip_points,
                'start_at'            => $startAt,
                'expire_at'           => $expireAt,
                'membership_status'   => 'active',
            ]);

            // Award SVIP Points to SVIP Leaderboard (Daily, Weekly, Monthly)
            if ($package->svip_points > 0) {
                $this->addScore(
                    userId: $user->id,
                    category: 'svip',
                    score: (float) $package->svip_points,
                    sourceType: $sourceType,
                    sourceId: $membership->id,
                    idempotencyKey: "svip_mem_{$membership->id}",
                    meta: [
                        'package_id'   => $package->id,
                        'package_name' => $package->name,
                        'svip_level'   => $package->svip_level,
                    ]
                );
            }

            return [
                'membership'      => $membership->load('package'),
                'remaining_coins' => (int) $wallet->fresh()->balance,
                'points_awarded'  => (int) $package->svip_points,
            ];
        });
    }

    /**
     * Claim an available Leaderboard Reward (atomic, single-claim enforced by DB unique constraint).
     */
    public function claimReward(User $user, int $resultId): array
    {
        return DB::transaction(function () use ($user, $resultId) {
            $result = LeaderboardResult::where('id', $resultId)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($result->reward_status === 'claimed' || $result->reward_status === 'auto_credited') {
                throw ValidationException::withMessages([
                    'result_id' => ['This ranking reward has already been claimed.'],
                ]);
            }

            if ($result->reward_status !== 'available' || (float) $result->reward_amount <= 0) {
                throw ValidationException::withMessages([
                    'result_id' => ['No claimable reward is available for this ranking result.'],
                ]);
            }

            // Double-check claim table
            if (LeaderboardRewardClaim::where('result_id', $result->id)->exists()) {
                throw ValidationException::withMessages([
                    'result_id' => ['Reward already claimed.'],
                ]);
            }

            $amount = (float) $result->reward_amount;
            $type = $result->reward_type ?: 'diamonds';

            if ($type === 'svip_points') {
                $this->addScore(
                    userId: $user->id,
                    category: 'svip',
                    score: $amount,
                    sourceType: 'reward_claim',
                    sourceId: $result->id,
                    idempotencyKey: "lb_claim_svip_{$result->id}"
                );
            } else {
                $wallet = Wallet::firstOrCreate(
                    ['user_id' => $user->id],
                    ['balance' => (int) ($user->coins ?? 0), 'earnings' => 0]
                );
                $wallet->increment('balance', (int) round($amount));
                $user->increment('coins', (int) round($amount));
            }

            $claim = LeaderboardRewardClaim::create([
                'user_id'       => $user->id,
                'result_id'     => $result->id,
                'reward_type'   => $type,
                'reward_amount' => $amount,
                'status'        => 'claimed',
                'claimed_at'    => now(),
            ]);

            $result->update(['reward_status' => 'claimed']);

            return [
                'claim'  => $claim,
                'result' => $result->fresh(),
            ];
        });
    }

    /**
     * Finalize a completed period (Daily / Weekly / Monthly) and assign rewards.
     */
    public function finalizePeriod(string $periodType, ?Carbon $reference = null): int
    {
        $periodType = in_array($periodType, self::PERIODS, true) ? $periodType : 'daily';
        $bounds = $this->getPreviousPeriodBounds($periodType, $reference);
        $finalizedCount = 0;

        foreach (self::CATEGORIES as $category) {
            $catConfig = LeaderboardCategory::where('name', $category)->first();
            $excludeBlocked = $catConfig ? (bool) $catConfig->exclude_blocked_users : true;
            $autoReward = $catConfig ? (bool) $catConfig->auto_reward : true;
            $autoClaim = $catConfig ? (bool) $catConfig->auto_claim : false;

            $rewards = LeaderboardReward::where('category', $category)
                ->where('period_type', $periodType)
                ->where('status', true)
                ->orderBy('rank_from')
                ->get();

            $query = LeaderboardScore::query()
                ->join('users', 'users.id', '=', 'leaderboard_scores.user_id')
                ->where('leaderboard_scores.category', $category)
                ->where('leaderboard_scores.period_type', $periodType)
                ->where('leaderboard_scores.period_start', $bounds['start_utc'])
                ->where('leaderboard_scores.total_score', '>', 0);

            if ($excludeBlocked) {
                $query->where('users.is_active', true)->where('users.is_locked', false);
            }

            $scores = $query
                ->select('leaderboard_scores.*')
                ->orderByDesc('leaderboard_scores.total_score')
                ->orderBy('leaderboard_scores.updated_at', 'asc')
                ->limit(100)
                ->get();

            $rank = 1;
            foreach ($scores as $scoreRow) {
                $matchedReward = $autoReward ? $this->matchRewardForRank($rewards, $rank) : null;
                $rewardAmount = $matchedReward ? (float) $matchedReward->reward_value : 0;
                $rewardType = $matchedReward ? $matchedReward->reward_type : null;
                $rewardStatus = $rewardAmount > 0 ? 'available' : 'none';

                $result = LeaderboardResult::firstOrCreate(
                    [
                        'user_id'      => $scoreRow->user_id,
                        'category'     => $category,
                        'period_type'  => $periodType,
                        'period_start' => $bounds['start_utc'],
                    ],
                    [
                        'period_end'    => $bounds['end_utc'],
                        'final_rank'    => $rank,
                        'final_score'   => $scoreRow->total_score,
                        'reward_amount' => $rewardAmount,
                        'reward_type'   => $rewardType,
                        'badge_name'    => $matchedReward?->badge_name,
                        'reward_status' => $rewardStatus,
                    ]
                );

                // Auto-claim if Admin enabled Auto-Claim
                if ($autoClaim && $result->reward_status === 'available' && $result->user) {
                    try {
                        $this->claimReward($result->user, $result->id);
                        $result->update(['reward_status' => 'auto_credited']);
                    } catch (\Throwable $e) {}
                }

                $scoreRow->update(['rank_position' => $rank]);
                $rank++;
                $finalizedCount++;
            }
        }

        return $finalizedCount;
    }

    /**
     * Expire overdue SVIP memberships (keeps historical rankings intact).
     */
    public function expireOverdueMemberships(): int
    {
        return SvipMembership::where('membership_status', 'active')
            ->where('expire_at', '<=', now())
            ->update(['membership_status' => 'expired']);
    }

    /**
     * Log Admin action to leaderboard_audit_logs.
     */
    public function logAudit(?int $adminId, string $action, ?int $targetUserId = null, ?string $category = null, array $details = []): void
    {
        LeaderboardAuditLog::create([
            'admin_id'       => $adminId,
            'action'         => $action,
            'target_user_id' => $targetUserId,
            'category'       => $category,
            'details'        => $details,
            'created_at'     => now(),
        ]);
    }

    private function getActiveSvipMap(array $userIds)
    {
        if (empty($userIds)) {
            return collect();
        }

        return SvipMembership::with('package')
            ->whereIn('user_id', $userIds)
            ->where('membership_status', 'active')
            ->where('expire_at', '>', now())
            ->orderByDesc('svip_level')
            ->get()
            ->keyBy('user_id');
    }

    private function matchRewardForRank($rewards, int $rank): ?LeaderboardReward
    {
        foreach ($rewards as $reward) {
            if ($rank >= $reward->rank_from && $rank <= $reward->rank_to) {
                return $reward;
            }
        }
        return null;
    }

    private function formatRankingEntry(
        int $rank,
        User $user,
        int $score,
        string $scoreUnit,
        ?PeriodRankBadge $badgeConfig,
        ?SvipMembership $svipMembership,
        ?LeaderboardReward $reward,
        ?string $rankMedalUrl = null
    ): array {
        $svipFrameAsset = \App\Models\SvipAsset::where('asset_type', 'frame')->where('status', true)->first();
        $defaultTopFrameUrl = null;
        if ($svipFrameAsset && !empty($svipFrameAsset->asset_url)) {
            $origin = app()->runningInConsole() ? rtrim((string) config('app.url'), '/') : rtrim(request()->getSchemeAndHttpHost(), '/');
            $defaultTopFrameUrl = $origin . '/' . ltrim(str_replace('\\', '/', $svipFrameAsset->asset_url), '/');
        }

        $avatarFrame = $svipMembership?->package?->frame_url
            ?: ($rank === 1 ? $defaultTopFrameUrl : null)
            ?: $badgeConfig?->avatar_frame_url
            ?: $user->avatar_frame_url
            ?: $user->base_frame_url;

        return [
            'rank'                 => $rank,
            'user_id'              => $user->id,
            'id'                   => $user->id,
            'account_id'           => $user->account_id ?? (string) (100000 + $user->id),
            'name'                 => $user->display_name ?? $user->name ?? 'User_' . $user->id,
            'display_name'         => $user->display_name ?? $user->name ?? 'User_' . $user->id,
            'avatar'               => $user->avatar_url ?: asset('assets/images/defaults/avatar-male.png'),
            'avatar_url'           => $user->avatar_url ?: asset('assets/images/defaults/avatar-male.png'),
            'level'                => $user->level ?: 'Lv.1',
            'level_number'         => $user->level_number ?: 1,
            'current_level'        => $user->current_level ?: 1,
            'display_level'        => $user->display_level ?: 'Lv.1',
            'country'              => $user->country ?? 'Bangladesh',
            'country_flag'         => $user->country_flag ?? '🇧🇩',
            'score'                => $score,
            'consume'              => $score,
            'consume_formatted'    => self::formatNumber($score),
            'diamonds'             => $score,
            'score_unit'           => $scoreUnit,
            'svip_level'           => $svipMembership?->svip_level ?? 0,
            'svip_name'            => $svipMembership?->package?->name,
            'nickname_color'       => $svipMembership?->package?->nickname_color,
            'badge_icon_url'       => $rankMedalUrl ?: $badgeConfig?->badge_icon_url,
            'rank_medal_url'       => $rankMedalUrl ?: $badgeConfig?->badge_icon_url,
            'avatar_frame_url'     => $avatarFrame,
            'base_frame_url'       => $user->base_frame_url ?: $avatarFrame,
            'rank_badge_frame_url' => $badgeConfig?->avatar_frame_url ?: $user->rank_badge_frame_url,
            'rank_badge_icon_url'  => $badgeConfig?->badge_icon_url ?: $user->rank_badge_icon_url,
            'reward_preview'       => $reward ? [
                'title'        => $reward->title,
                'reward_type'  => $reward->reward_type,
                'reward_value' => (float) $reward->reward_value,
                'badge_name'   => $reward->badge_name,
            ] : null,
        ];
    }

    public static function formatNumber(int $num): string
    {
        if ($num >= 1000000000) {
            return round($num / 1000000000, 1) . 'B';
        }
        if ($num >= 1000000) {
            return round($num / 1000000, 1) . 'M';
        }
        if ($num >= 1000) {
            return round($num / 1000, 1) . 'k';
        }
        return (string) $num;
    }

    public function formatCountdown(int $seconds): string
    {
        $days = intdiv($seconds, 86400);
        $hours = intdiv($seconds % 86400, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $secs = $seconds % 60;

        return sprintf('%dd %02d:%02d:%02d', $days, $hours, $minutes, $secs);
    }
}
