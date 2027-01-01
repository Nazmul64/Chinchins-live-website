<?php

namespace App\Services;

use App\Models\SvipAsset;
use App\Models\SvipBanner;
use App\Models\SvipLevel;
use App\Models\SvipLevelPrivilege;
use App\Models\SvipMembershipLog;
use App\Models\SvipMonthlyPoint;
use App\Models\SvipPointRedemption;
use App\Models\SvipPointTransaction;
use App\Models\SvipPrivilege;
use App\Models\SvipSetting;
use App\Models\SvipShopItem;
use App\Models\SvipUpgradeHistory;
use App\Models\User;
use App\Models\UserSvipMembership;
use App\Models\Wallet;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SvipMembershipService
{
    public const TIMEZONE = 'Asia/Dhaka';

    public function currentMonth(): string
    {
        return Carbon::now(self::TIMEZONE)->format('Y-m');
    }

    public function diamondsPerPoint(): int
    {
        return max(1, (int) SvipSetting::getVal('diamonds_per_point', 1000));
    }

    /**
     * Earn SVIP Monthly Points from an eligible Diamond activity (idempotent per transaction ID).
     */
    public function earnPointsFromDiamonds(
        int $userId,
        float $diamondAmount,
        string $sourceType = 'gift_spending',
        ?int $referenceId = null,
        ?string $idempotencyKey = null
    ): int {
        if ($userId <= 0 || $diamondAmount <= 0) {
            return 0;
        }

        $eligibleSetting = SvipSetting::getVal('eligible_activity', 'gift_spending');
        if ($eligibleSetting !== 'both' && $sourceType !== 'admin_grant' && $eligibleSetting !== $sourceType) {
            return 0;
        }

        $rate = $this->diamondsPerPoint();
        $points = (int) floor($diamondAmount / $rate);
        if ($points <= 0 && $sourceType !== 'admin_grant') {
            return 0;
        }

        $month = $this->currentMonth();
        $key = $idempotencyKey ?: "svip_pt_{$sourceType}_{$userId}_" . ($referenceId ?? uniqid('', true));

        return DB::transaction(function () use ($userId, $diamondAmount, $points, $sourceType, $referenceId, $month, $key) {
            if (SvipPointTransaction::where('idempotency_key', $key)->exists()) {
                return 0;
            }

            SvipPointTransaction::create([
                'user_id'             => $userId,
                'source_type'         => $sourceType,
                'source_reference_id' => $referenceId,
                'idempotency_key'     => $key,
                'diamond_amount'      => $diamondAmount,
                'points_earned'       => $points,
                'transaction_month'   => $month,
                'created_at'          => now(),
            ]);

            $monthly = SvipMonthlyPoint::where('user_id', $userId)
                ->where('month', $month)
                ->lockForUpdate()
                ->first();

            $activeLevelNum = $this->getUserActiveLevelNumber($userId);

            if ($monthly) {
                $monthly->total_eligible_diamonds = (float) $monthly->total_eligible_diamonds + $diamondAmount;
                $monthly->total_points = (int) $monthly->total_points + $points;
                $monthly->current_level = $activeLevelNum;
                $monthly->next_level = min(8, $activeLevelNum + 1);
                $monthly->save();
            } else {
                SvipMonthlyPoint::create([
                    'user_id'                 => $userId,
                    'month'                   => $month,
                    'total_eligible_diamonds' => $diamondAmount,
                    'total_points'            => $points,
                    'current_level'           => $activeLevelNum,
                    'next_level'              => min(8, $activeLevelNum + 1),
                ]);
            }

            // Sync into SVIP Leaderboard as well
            try {
                app(LeaderboardService::class)->addScore(
                    userId: $userId,
                    category: 'svip',
                    score: (float) $points,
                    sourceType: 'svip_points',
                    sourceId: $referenceId,
                    idempotencyKey: "lb_svip_pts_{$key}"
                );
            } catch (\Throwable $e) {}

            return $points;
        });
    }

    /**
     * Get user's active SVIP level number (0 if Free / Expired).
     */
    public function getUserActiveLevelNumber(int $userId): int
    {
        $membership = UserSvipMembership::with('level')->where('user_id', $userId)->first();
        if (!$membership || !$membership->level) {
            return 0;
        }
        if ($membership->current_status === 'active' && (!$membership->expires_at || $membership->expires_at->isFuture())) {
            return (int) $membership->level->level_number;
        }
        return 0;
    }

    /**
     * Backend entitlement validation (NEVER trust Flutter UI alone for HD Call, Room Lock, etc.).
     */
    public function userHasPrivilege(int $userId, string $privilegeCode): bool
    {
        $levelNum = $this->getUserActiveLevelNumber($userId);
        if ($levelNum <= 0) {
            return false;
        }
        $level = SvipLevel::where('level_number', $levelNum)->first();
        $privilege = SvipPrivilege::where('code', $privilegeCode)->where('status', true)->first();
        if (!$level || !$privilege) {
            return false;
        }
        return SvipLevelPrivilege::where('svip_level_id', $level->id)
            ->where('privilege_id', $privilege->id)
            ->where('is_enabled', true)
            ->exists();
    }

    /**
     * Full SVIP Overview for Flutter SVIP Membership Screen.
     */
    public function getOverview(User $user): array
    {
        $month = $this->currentMonth();
        $levels = SvipLevel::with(['levelPrivileges.privilege', 'assets'])
            ->where('status', true)
            ->orderBy('level_number')
            ->get();

        $membership = UserSvipMembership::with('level')->where('user_id', $user->id)->first();
        $isActive = $membership && $membership->current_status === 'active' && (!$membership->expires_at || $membership->expires_at->isFuture());
        $currentLevelNum = $isActive ? (int) ($membership->level?->level_number ?? 0) : 0;
        $currentLevel = $levels->firstWhere('level_number', $currentLevelNum) ?? $levels->first();
        $nextLevel = $levels->firstWhere('level_number', $currentLevelNum + 1);

        $monthly = SvipMonthlyPoint::where('user_id', $user->id)->where('month', $month)->first();
        $monthlyPoints = (int) ($monthly?->total_points ?? 0);
        $spentPoints = (int) ($monthly?->spent_points ?? 0);
        $availablePoints = max(0, $monthlyPoints - $spentPoints);
        $targetPoints = (int) ($nextLevel?->required_points ?? $currentLevel?->monthly_target ?? 400);
        $remaining = max(0, $targetPoints - $monthlyPoints);
        $progress = $targetPoints > 0 ? min(1.0, $monthlyPoints / $targetPoints) : 1.0;

        $daysRemaining = ($isActive && $membership->expires_at)
            ? max(0, (int) now()->diffInDays($membership->expires_at, false))
            : 0;

        $formattedLevels = $levels->map(fn (SvipLevel $lvl) => $this->formatLevel($lvl, $currentLevelNum, $monthlyPoints))->values()->all();

        $defaultFramePath = SvipAsset::where('asset_type', 'frame')->where('status', true)->value('asset_url');
        $currentFramePath = $currentLevel?->assets?->firstWhere('asset_type', 'frame')?->asset_url ?: $defaultFramePath;
        $activeAssets = $isActive && $currentLevel
            ? $currentLevel->assets->where('status', true)->map(fn ($a) => [
                'id'         => $a->id,
                'asset_type' => $a->asset_type,
                'title'      => $a->title,
                'asset_url'  => $this->resolveAssetUrl($a->asset_url),
                'media_type' => $this->detectMediaType($a->asset_url),
            ])->values()->all()
            : [];

        return [
            'status'                   => true,
            'success'                  => true,
            'current_level_number'     => $currentLevelNum,
            'current_level_name'       => $currentLevel?->name ?? 'SVIP0',
            'current_tier_label'       => $currentLevel?->tier_label ?? 'Free Member',
            'current_color_hex'        => $currentLevel?->color_hex ?? '#64748B',
            'current_badge_icon_url'   => $this->resolveAssetUrl($currentLevel?->badge_icon),
            'current_badge_media_type' => $this->detectMediaType($currentLevel?->badge_icon),
            'current_frame_url'        => $this->resolveAssetUrl($currentFramePath),
            'is_active'                => (bool) $isActive,
            'membership_status'        => $isActive ? 'active' : ($membership ? 'expired' : 'free'),
            'activated_at'             => $membership?->activated_at?->toIso8601String(),
            'expires_at'               => $membership?->expires_at?->toIso8601String(),
            'days_remaining'           => $daysRemaining,
            'available_points'         => $availablePoints,
            'banners'                  => $this->getActiveBanners(),
            'backgrounds'              => [
                'hero_card_bg_url'        => $this->resolveAssetUrl(SvipSetting::getVal('hero_card_bg')),
                'points_shop_card_bg_url' => $this->resolveAssetUrl(SvipSetting::getVal('points_shop_card_bg')),
                'page_bg_url'             => $this->resolveAssetUrl(SvipSetting::getVal('page_bg')),
            ],
            'active_assets'            => $activeAssets,
            'monthly_progress'         => [
                'month'                   => $month,
                'current_points'          => $monthlyPoints,
                'spent_points'            => $spentPoints,
                'available_points'        => $availablePoints,
                'target_points'           => $targetPoints,
                'remaining_points'        => $remaining,
                'progress_ratio'          => round($progress, 4),
                'next_level_name'         => $nextLevel?->name ?? 'MAX',
                'next_level_number'       => $nextLevel?->level_number ?? $currentLevelNum,
                'diamonds_per_point'      => $this->diamondsPerPoint(),
                'total_eligible_diamonds' => (float) ($monthly?->total_eligible_diamonds ?? 0),
                'earn_rule_text'          => 'Earn 1 Point per ' . number_format($this->diamondsPerPoint()) . ' Diamonds',
            ],
            'levels' => $formattedLevels,
        ];
    }

    private ?array $minPrivilegeLevelMap = null;

    private function getMinPrivilegeLevelMap(): array
    {
        if ($this->minPrivilegeLevelMap !== null) {
            return $this->minPrivilegeLevelMap;
        }
        $rows = DB::table('svip_level_privileges as lp')
            ->join('svip_levels as l', 'l.id', '=', 'lp.svip_level_id')
            ->where('lp.is_enabled', true)
            ->where('l.level_number', '>', 0)
            ->groupBy('lp.privilege_id')
            ->selectRaw('lp.privilege_id, MIN(l.level_number) as min_lvl')
            ->pluck('min_lvl', 'privilege_id')
            ->toArray();
        $this->minPrivilegeLevelMap = $rows;
        return $rows;
    }

    public function detectMediaType(?string $path): string
    {
        if (empty($path)) {
            return 'image';
        }
        $clean = strtolower((string) parse_url($path, PHP_URL_PATH));
        if (preg_match('/\.(mp4|webm|mov|m4v)$/', $clean)) {
            return 'video';
        }
        return 'image';
    }

    public function getActiveBanners(): array
    {
        return SvipBanner::where('status', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (SvipBanner $b) => [
                'id'          => $b->id,
                'title'       => $b->title,
                'subtitle'    => $b->subtitle,
                'button_text' => $b->button_text ?: 'Go Complete',
                'media_url'   => $this->resolveAssetUrl($b->media_url),
                'media_type'  => $b->media_type ?: $this->detectMediaType($b->media_url),
                'action_url'  => $b->action_url,
            ])
            ->values()
            ->all();
    }

    public function formatLevel(SvipLevel $lvl, int $userActiveLevel = 0, int $userMonthlyPoints = 0): array
    {
        $codeToAssetType = [
            'avatar_frame'      => 'frame',
            'vip_nameplate'     => 'nameplate',
            'profile_card'      => 'profile_card',
            'entry_banner'      => 'entry_banner',
            'entry_effect'      => 'entry_effect',
            'vip_chat_identity' => 'chat_bubble',
        ];
        $minLevelMap = $this->getMinPrivilegeLevelMap();
        $activeAssetsByType = $lvl->assets->where('status', true)->keyBy('asset_type');

        $privileges = $lvl->levelPrivileges
            ->filter(fn ($lp) => $lp->privilege && $lp->privilege->status)
            ->sortBy(fn ($lp) => $lp->privilege->sort_order)
            ->map(function ($lp) use ($codeToAssetType, $activeAssetsByType, $minLevelMap, $userActiveLevel, $lvl) {
                $code = $lp->privilege->code;
                $assetType = $codeToAssetType[$code] ?? null;
                $asset = $assetType ? $activeAssetsByType->get($assetType) : null;
                $rawMedia = $asset?->asset_url ?: $lp->privilege->icon_url;

                return [
                    'id'                => $lp->privilege->id,
                    'code'              => $code,
                    'name'              => $lp->privilege->name,
                    'subtitle'          => $lp->privilege->subtitle,
                    'category'          => $lp->privilege->category,
                    'icon'              => $lp->privilege->icon,
                    'media_url'         => $this->resolveAssetUrl($rawMedia),
                    'media_type'        => $this->detectMediaType($rawMedia),
                    'required_level'    => (int) ($minLevelMap[$lp->privilege->id] ?? 1),
                    'is_enabled'        => (bool) $lp->is_enabled,
                    'is_unlocked'       => (bool) $lp->is_enabled && ($userActiveLevel >= $lvl->level_number && $lvl->level_number > 0),
                    'privilege_value'   => $lp->privilege_value,
                ];
            })
            ->values()
            ->all();

        $eligibleByPoints = $lvl->level_number > $userActiveLevel && $userMonthlyPoints >= $lvl->required_points;

        return [
            'id'                 => $lvl->id,
            'level_number'       => $lvl->level_number,
            'name'               => $lvl->name,
            'tier_label'         => $lvl->tier_label,
            'color_hex'          => $lvl->color_hex,
            'badge_icon'         => $lvl->badge_icon,
            'badge_icon_url'     => $this->resolveAssetUrl($lvl->badge_icon),
            'badge_media_type'   => $this->detectMediaType($lvl->badge_icon),
            'frame_url'          => $this->resolveAssetUrl($lvl->assets->firstWhere('asset_type', 'frame')?->asset_url),
            'required_points'    => $lvl->required_points,
            'monthly_target'     => $lvl->monthly_target,
            'price_diamonds'     => $lvl->price_diamonds,
            'duration_days'      => $lvl->duration_days,
            'upgrade_enabled'    => (bool) $lvl->upgrade_enabled,
            'eligible_by_points' => $eligibleByPoints,
            'is_current'         => $lvl->level_number === $userActiveLevel,
            'is_unlocked_tier'   => $userActiveLevel >= $lvl->level_number,
            'privileges'         => $privileges,
            'assets'             => $lvl->assets->where('status', true)->map(fn ($a) => [
                'id'         => $a->id,
                'asset_type' => $a->asset_type,
                'title'      => $a->title,
                'asset_url'  => $this->resolveAssetUrl($a->asset_url),
                'media_type' => $this->detectMediaType($a->asset_url),
            ])->values()->all(),
            'unlocked_count'     => collect($privileges)->where('is_enabled', true)->count(),
        ];
    }

    private function resolveAssetUrl(?string $raw): ?string
    {
        if (empty($raw)) {
            return null;
        }
        $clean = str_replace('\\', '/', trim($raw));
        $origin = app()->runningInConsole() ? rtrim((string) config('app.url'), '/') : rtrim(request()->getSchemeAndHttpHost(), '/');
        if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
            $path = ltrim((string) (parse_url($clean, PHP_URL_PATH) ?: ''), '/');
            if ($path !== '' && is_file(public_path($path))) {
                return $origin . '/' . $path;
            }
            return $clean;
        }
        return $origin . '/' . ltrim($clean, '/');
    }

    /**
     * Upgrade user's SVIP membership (validates points OR direct Diamond purchase).
     */
    public function upgradeMembership(User $user, int $targetLevelId, string $mode = 'auto'): array
    {
        $target = SvipLevel::where('status', true)->findOrFail($targetLevelId);
        if ($target->level_number <= 0 || !$target->upgrade_enabled) {
            throw ValidationException::withMessages(['level_id' => ['Selected SVIP level is not available for upgrade.']]);
        }

        $month = $this->currentMonth();

        return DB::transaction(function () use ($user, $target, $mode, $month) {
            $currentNum = $this->getUserActiveLevelNumber($user->id);
            $monthly = SvipMonthlyPoint::where('user_id', $user->id)->where('month', $month)->first();
            $currentPoints = (int) ($monthly?->total_points ?? 0);

            $usePoints = ($mode === 'points') || ($mode === 'auto' && $currentPoints >= $target->required_points);
            $diamondsSpent = 0;
            $pointsUsed = 0;

            if ($usePoints) {
                if ($currentPoints < $target->required_points) {
                    throw ValidationException::withMessages([
                        'points' => ["Need {$target->required_points} SVIP Points (you have {$currentPoints})."],
                    ]);
                }
                $pointsUsed = (int) $target->required_points;
            } else {
                // Direct Diamond upgrade
                $price = (int) $target->price_diamonds;
                $wallet = Wallet::where('user_id', $user->id)->lockForUpdate()->first();
                if (!$wallet) {
                    $wallet = Wallet::create(['user_id' => $user->id, 'balance' => (int) ($user->coins ?? 0), 'earnings' => 0]);
                    $wallet = Wallet::where('user_id', $user->id)->lockForUpdate()->first();
                }
                if ($wallet->balance < $price) {
                    throw ValidationException::withMessages([
                        'balance' => ["Insufficient Diamonds. Required: {$price}, Available: {$wallet->balance}"],
                    ]);
                }
                if ($price > 0) {
                    $wallet->decrement('balance', $price);
                    $user->decrement('coins', $price);
                    $diamondsSpent = $price;
                }
            }

            $duration = max(1, (int) ($target->duration_days ?: SvipSetting::getVal('default_duration_days', 30)));
            $now = now();
            $expiresAt = $now->copy()->addDays($duration);

            $membership = UserSvipMembership::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'svip_level_id'  => $target->id,
                    'current_status' => 'active',
                    'activated_at'   => $now,
                    'expires_at'     => $expiresAt,
                    'renewed_at'     => $now,
                ]
            );

            SvipUpgradeHistory::create([
                'user_id'        => $user->id,
                'from_level'     => $currentNum,
                'to_level'       => $target->level_number,
                'points_used'    => $pointsUsed,
                'diamonds_spent' => $diamondsSpent,
                'action_type'    => 'upgrade',
                'created_at'     => $now,
            ]);

            SvipMembershipLog::create([
                'user_id'    => $user->id,
                'actor_id'   => $user->id,
                'event'      => 'svip_upgraded',
                'details'    => [
                    'from_level'     => $currentNum,
                    'to_level'       => $target->level_number,
                    'diamonds_spent' => $diamondsSpent,
                    'points_used'    => $pointsUsed,
                    'expires_at'     => $expiresAt->toIso8601String(),
                ],
                'created_at' => $now,
            ]);

            // Award SVIP Leaderboard points if upgraded with Diamonds
            if ($diamondsSpent > 0) {
                try {
                    app(LeaderboardService::class)->addScore(
                        userId: $user->id,
                        category: 'svip',
                        score: (float) max(100, $target->required_points),
                        sourceType: 'svip_upgrade',
                        sourceId: $membership->id,
                        idempotencyKey: 'svip_lvl_upg_' . $user->id . '_' . $target->level_number . '_' . $now->timestamp
                    );
                } catch (\Throwable $e) {}
            }

            return [
                'membership'     => $membership->load('level'),
                'from_level'     => $currentNum,
                'to_level'       => $target->level_number,
                'diamonds_spent' => $diamondsSpent,
                'points_used'    => $pointsUsed,
                'expires_at'     => $expiresAt->toIso8601String(),
            ];
        });
    }

    /**
     * Renew user's current SVIP membership.
     */
    public function renewMembership(User $user): array
    {
        $membership = UserSvipMembership::with('level')->where('user_id', $user->id)->first();
        if (!$membership || !$membership->level || $membership->level->level_number <= 0) {
            throw ValidationException::withMessages(['membership' => ['No existing SVIP membership to renew. Please upgrade first.']]);
        }

        return $this->upgradeMembership($user, (int) $membership->svip_level_id, 'auto');
    }

    /**
     * Get SVIP Points Shop items, user's available points & recent redemptions.
     */
    public function getShopData(?User $user, ?string $category = null): array
    {
        $month = $this->currentMonth();
        $activeLevel = $user ? $this->getUserActiveLevelNumber($user->id) : 0;
        $monthly = $user
            ? SvipMonthlyPoint::where('user_id', $user->id)->where('month', $month)->first()
            : null;
        $totalPoints = (int) ($monthly?->total_points ?? 0);
        $spentPoints = (int) ($monthly?->spent_points ?? 0);
        $availablePoints = max(0, $totalPoints - $spentPoints);
        $userCoins = (int) ($user?->coins ?? 0);

        $query = SvipShopItem::where('status', true)
            ->orderBy('sort_order')
            ->orderBy('id');

        if ($category && $category !== 'all') {
            $query->where('category', strtolower($category));
        }

        $userRedemptionMap = $user
            ? SvipPointRedemption::where('user_id', $user->id)
                ->whereIn('status', ['fulfilled', 'pending'])
                ->get()
                ->groupBy('shop_item_id')
            : collect();

        $items = $query->get()->map(function (SvipShopItem $item) use ($activeLevel, $availablePoints, $userCoins, $userRedemptionMap) {
            $lockedByLevel = $item->min_svip_level > 0 && $activeLevel < $item->min_svip_level;
            $outOfStock = $item->stock !== null && $item->stock <= 0;
            $itemOrders = $userRedemptionMap->get($item->id, collect());
            $ownedOrder = $itemOrders->firstWhere('status', 'fulfilled');
            $isOwned = $ownedOrder !== null;
            $hasPending = $itemOrders->contains('status', 'pending');
            $cost = (int) $item->points_cost;

            return [
                'id'                  => $item->id,
                'title'               => $item->title,
                'subtitle'            => $item->subtitle ?: ($item->delivery_type === 'manual_service' ? 'Manual service' : 'Instant unlock'),
                'description'         => $item->subtitle ?: 'Buy to unlock this exclusive SVIP item. Use it on your profile or gift it to any user.',
                'category'            => $item->category,
                'media_url'           => $this->resolveAssetUrl($item->media_url),
                'media_type'          => $item->media_type ?: $this->detectMediaType($item->media_url),
                'points_cost'         => $cost,
                'coins_cost'          => $cost,
                'min_svip_level'      => (int) $item->min_svip_level,
                'delivery_type'       => $item->delivery_type,
                'stock'               => $item->stock,
                'redemptions_left'    => $item->stock,
                'is_out_of_stock'     => $outOfStock,
                'is_locked_by_level'  => $lockedByLevel,
                'is_owned'            => $isOwned,
                'owned_redemption_id' => $ownedOrder?->id,
                'is_equipped'         => (bool) ($ownedOrder?->is_equipped ?? false),
                'has_pending_order'   => $hasPending,
                'can_afford'          => $userCoins >= $cost || $availablePoints >= $cost,
                'can_afford_coins'    => $userCoins >= $cost,
            ];
        })->values()->all();

        $redemptions = $user
            ? SvipPointRedemption::where('user_id', $user->id)
                ->orderByDesc('created_at')
                ->limit(30)
                ->get()
                ->map(fn (SvipPointRedemption $r) => [
                    'id'           => $r->id,
                    'shop_item_id' => $r->shop_item_id,
                    'item_title'   => $r->item_title,
                    'category'     => $r->category,
                    'points_spent' => $r->points_spent,
                    'status'       => $r->status,
                    'admin_note'   => $r->admin_note,
                    'created_at'   => $r->created_at?->toIso8601String(),
                    'fulfilled_at' => $r->fulfilled_at?->toIso8601String(),
                ])
                ->values()
                ->all()
            : [];

        return [
            'status'               => true,
            'success'              => true,
            'user_coins'           => $userCoins,
            'available_points'     => $availablePoints,
            'total_points'         => $totalPoints,
            'spent_points'         => $spentPoints,
            'current_level_number' => $activeLevel,
            'month'                => $month,
            'items'                => $items,
            'redemptions'          => $redemptions,
        ];
    }

    /**
     * Atomically buy/redeem an SVIP Shop item using user's Coins (default) or SVIP Points.
     */
    public function redeemShopItem(User $user, int $itemId, string $mode = 'coins'): array
    {
        $month = $this->currentMonth();

        return DB::transaction(function () use ($user, $itemId, $month, $mode) {
            $item = SvipShopItem::where('status', true)->lockForUpdate()->findOrFail($itemId);
            $freshUser = User::where('id', $user->id)->lockForUpdate()->firstOrFail();

            if ($item->stock !== null && $item->stock <= 0) {
                throw ValidationException::withMessages([
                    'stock' => ['This item is currently out of stock.'],
                ]);
            }

            $cost = (int) $item->points_cost;
            $availablePoints = 0;

            if ($mode === 'points') {
                $monthly = SvipMonthlyPoint::where('user_id', $user->id)
                    ->where('month', $month)
                    ->lockForUpdate()
                    ->first();

                $totalPoints = (int) ($monthly?->total_points ?? 0);
                $spentPoints = (int) ($monthly?->spent_points ?? 0);
                $availablePoints = max(0, $totalPoints - $spentPoints);

                if ($availablePoints < $cost) {
                    throw ValidationException::withMessages([
                        'points' => ["Insufficient SVIP Points. Need " . number_format($cost) . ", available " . number_format($availablePoints) . "."],
                    ]);
                }

                if ($monthly) {
                    $monthly->spent_points = $spentPoints + $cost;
                    $monthly->save();
                }
                $availablePoints = max(0, $availablePoints - $cost);
            } else {
                // Buy with Coins (Gems)
                $currentCoins = (int) ($freshUser->coins ?? 0);
                if ($currentCoins < $cost) {
                    throw ValidationException::withMessages([
                        'coins' => ["Insufficient Coins. Required: " . number_format($cost) . ", Available: " . number_format($currentCoins)],
                    ]);
                }

                $newCoins = $currentCoins - $cost;
                $freshUser->coins = $newCoins;
                $freshUser->save();

                try {
                    if (\Illuminate\Support\Facades\Schema::hasTable('wallets')) {
                        DB::table('wallets')
                            ->where('user_id', $freshUser->id)
                            ->update(['balance' => $newCoins, 'updated_at' => now()]);
                    }
                } catch (\Throwable $e) {}
            }

            if ($item->stock !== null) {
                $item->decrement('stock');
            }

            $now = now();
            $mediaUrl = $this->resolveAssetUrl($item->media_url);
            $mediaType = $item->media_type ?: $this->detectMediaType($item->media_url);

            $redemption = SvipPointRedemption::create([
                'user_id'          => $freshUser->id,
                'shop_item_id'     => $item->id,
                'item_title'       => $item->title,
                'category'         => $item->category,
                'media_url'        => $mediaUrl,
                'media_type'       => $mediaType,
                'points_spent'     => $cost,
                'redemption_month' => $month,
                'status'           => 'fulfilled',
                'is_equipped'      => false,
                'fulfilled_at'     => $now,
            ]);

            SvipMembershipLog::create([
                'user_id'    => $freshUser->id,
                'actor_id'   => $freshUser->id,
                'event'      => 'svip_shop_purchased',
                'details'    => [
                    'shop_item_id' => $item->id,
                    'item_title'   => $item->title,
                    'mode'         => $mode,
                    'cost'         => $cost,
                    'status'       => $redemption->status,
                ],
                'created_at' => $now,
            ]);

            \App\Services\LiveSyncService::bump(['svip', 'wallet', 'bag_items']);

            return [
                'redemption'       => $redemption,
                'available_points' => $availablePoints,
                'remaining_coins'  => (int) $freshUser->coins,
            ];
        });
    }

    /**
     * Get all owned SVIP Shop / SVIP Level / VIP Card items for the user's Profile Gallery.
     */
    public function getGalleryItems(User $user): array
    {
        $items = [];

        // 1. Owned SVIP Shop items (purchased or gifted)
        $redemptions = SvipPointRedemption::with('shopItem')
            ->where('user_id', $user->id)
            ->whereIn('status', ['fulfilled', 'pending'])
            ->orderByDesc('is_equipped')
            ->orderByDesc('id')
            ->get();

        foreach ($redemptions as $r) {
            $rawMedia = $r->media_url ?: $r->shopItem?->media_url;
            $resolved = $this->resolveAssetUrl($rawMedia);
            $giftedFromName = null;
            if ($r->gifted_from_user_id) {
                $sender = User::find($r->gifted_from_user_id);
                $giftedFromName = $sender?->name ?: ('ID ' . ($sender?->account_id ?? $r->gifted_from_user_id));
            }

            $items[] = [
                'id'               => $r->id,
                'source'           => 'svip_shop',
                'title'            => $r->item_title,
                'category'         => $r->category ?: 'props',
                'media_url'        => $resolved,
                'media_type'       => $r->media_type ?: $this->detectMediaType($rawMedia),
                'is_equipped'      => (bool) $r->is_equipped,
                'can_gift'         => true,
                'gifted_from_name' => $giftedFromName,
                'created_at'       => $r->created_at?->toIso8601String(),
            ];
        }

        // 2. Active SVIP Level Badge & Frame (if user owns SVIP1+)
        $membership = UserSvipMembership::with('level')
            ->where('user_id', $user->id)
            ->where('current_status', 'active')
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->first();
        if ($membership && $membership->level && $membership->level->level_number > 0) {
            $lvl = $membership->level;
            $badgeUrl = $this->resolveAssetUrl($lvl->badge_icon ?: $lvl->avatar_frame);
            $items[] = [
                'id'               => 0,
                'source'           => 'svip_level',
                'title'            => $lvl->name . ' Membership',
                'category'         => 'svip',
                'media_url'        => $badgeUrl,
                'media_type'       => $this->detectMediaType($badgeUrl),
                'is_equipped'      => true,
                'can_gift'         => false,
                'gifted_from_name' => null,
                'created_at'       => $membership->created_at?->toIso8601String(),
            ];
        }

        return $items;
    }

    /**
     * Equip/unequip a Gallery item onto the user's profile.
     */
    public function equipGalleryItem(User $user, int $redemptionId): SvipPointRedemption
    {
        return DB::transaction(function () use ($user, $redemptionId) {
            $item = SvipPointRedemption::where('user_id', $user->id)->lockForUpdate()->findOrFail($redemptionId);
            $newState = !$item->is_equipped;

            if ($newState) {
                SvipPointRedemption::where('user_id', $user->id)
                    ->where('category', $item->category)
                    ->where('id', '!=', $item->id)
                    ->update(['is_equipped' => false]);
            }

            $item->is_equipped = $newState;
            $item->save();

            \App\Services\LiveSyncService::bump(['svip', 'profile_ui']);
            return $item;
        });
    }

    /**
     * Gift an owned Gallery item to another user by Account ID or User ID.
     */
    public function giftGalleryItem(User $sender, int $redemptionId, string $recipientIdentifier): array
    {
        $cleanId = trim($recipientIdentifier);
        $recipient = User::where('account_id', $cleanId)
            ->orWhere('id', is_numeric($cleanId) ? (int) $cleanId : 0)
            ->first();

        if (!$recipient) {
            throw ValidationException::withMessages(['recipient' => ['Recipient user not found. Please check Account ID.']]);
        }
        if ($recipient->id === $sender->id) {
            throw ValidationException::withMessages(['recipient' => ['You cannot gift an item to yourself.']]);
        }

        return DB::transaction(function () use ($sender, $recipient, $redemptionId) {
            $item = SvipPointRedemption::where('user_id', $sender->id)->lockForUpdate()->findOrFail($redemptionId);
            $item->user_id = $recipient->id;
            $item->gifted_from_user_id = $sender->id;
            $item->gifted_to_user_id = $recipient->id;
            $item->is_equipped = false;
            $item->save();

            \App\Services\LiveSyncService::bump(['svip', 'gifts']);

            return [
                'item'           => $item,
                'recipient_name' => $recipient->name ?: ('ID ' . $recipient->account_id),
            ];
        });
    }
}
