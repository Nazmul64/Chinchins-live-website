<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Unified Financial Ledger, Host Gift Earnings, Refund Reversal, Charm Level & Achievement Engine.
 * Strictly separates Viewer Coins, Host Diamonds (creator_earnings_wallets), and Platform Revenue.
 */
class HonorEconomyService
{
    public static function getSetting(string $key, mixed $default = null): mixed
    {
        try {
            if (!Schema::hasTable('honor_social_settings')) {
                return $default;
            }
            $row = DB::table('honor_social_settings')->where('key', $key)->first();
            return $row ? $row->value : $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    public static function setSetting(string $key, mixed $value, string $group = 'general', ?string $description = null): void
    {
        DB::table('honor_social_settings')->updateOrInsert(
            ['key' => $key],
            [
                'value'       => (string) $value,
                'group'       => $group,
                'description' => $description,
                'updated_at'  => now(),
                'created_at'  => now(),
            ]
        );
    }

    public static function getAllSettings(): array
    {
        if (!Schema::hasTable('honor_social_settings')) {
            return [];
        }
        return DB::table('honor_social_settings')->pluck('value', 'key')->all();
    }

    /**
     * Get or initialize a Host's dedicated Earnings Wallet (creator_earnings_wallets).
     */
    public static function ensureHostWallet(int $userId): object
    {
        $wallet = DB::table('creator_earnings_wallets')->where('user_id', $userId)->lockForUpdate()->first();
        if (!$wallet) {
            $id = DB::table('creator_earnings_wallets')->insertGetId([
                'user_id'                   => $userId,
                'available_rcoins'          => 0,
                'pending_withdrawal_rcoins' => 0,
                'total_lifetime_rcoins'     => 0,
                'total_withdrawn_rcoins'    => 0,
                'total_gifts_received'      => 0,
                'created_at'                => now(),
                'updated_at'                => now(),
            ]);
            $wallet = DB::table('creator_earnings_wallets')->where('id', $id)->first();
        }
        return $wallet;
    }

    /**
     * Process a successful gift transaction into:
     * 1. Host Diamond Earnings Wallet (creator_earnings_wallets) — NEVER viewer recharge coins!
     * 2. Immutable Creator Earnings Ledger (creator_earnings_ledger)
     * 3. Platform Revenue & Host Split Record (host_earnings)
     * 4. Host Charm Level recalculation (charm_level_settings)
     * 5. Automatic Achievement evaluation for both sender & receiver
     */
    public static function creditGiftEarnings(
        int $giftTransactionId,
        int $senderId,
        int $receiverId,
        int $giftId,
        int $quantity,
        int $grossCoins,
        ?int $liveRoomId = null
    ): array {
        if ($grossCoins <= 0) {
            return ['status' => false, 'message' => 'Zero gift value'];
        }

        return DB::transaction(function () use ($giftTransactionId, $senderId, $receiverId, $giftId, $quantity, $grossCoins, $liveRoomId) {
            // Idempotency guard: never credit the same gift transaction twice
            $already = DB::table('creator_earnings_ledger')
                ->where('gift_transaction_id', $giftTransactionId)
                ->where('entry_type', 'gift_credit')
                ->first();
            if ($already) {
                return [
                    'status'          => true,
                    'already_credited'=> true,
                    'host_diamonds'   => (float) $already->rcoins_amount,
                    'platform_share'  => (float) $already->commission_diamonds,
                ];
            }

            $hostSharePct = max(0, min(100, (float) self::getSetting('host_gift_share_percent', 70)));
            $platformPct = max(0, min(100, (float) self::getSetting('platform_gift_share_percent', 100 - $hostSharePct)));
            $convRate = max(0.01, (float) self::getSetting('coin_to_diamond_rate', 1));

            $hostNetCoins = round($grossCoins * ($hostSharePct / 100), 2);
            $platformCoins = round($grossCoins - $hostNetCoins, 2);
            $hostDiamonds = round($hostNetCoins * $convRate, 2);

            $wallet = self::ensureHostWallet($receiverId);
            $newAvailable = round(((float) $wallet->available_rcoins) + $hostDiamonds, 2);
            $newLifetime = round(((float) $wallet->total_lifetime_rcoins) + $hostDiamonds, 2);
            $newGiftCount = ((int) $wallet->total_gifts_received) + max(1, $quantity);

            DB::table('creator_earnings_wallets')->where('user_id', $receiverId)->update([
                'available_rcoins'      => $newAvailable,
                'total_lifetime_rcoins' => $newLifetime,
                'total_gifts_received'  => $newGiftCount,
                'updated_at'            => now(),
            ]);

            $ledgerRef = 'GEL-' . strtoupper(Str::random(10));
            DB::table('creator_earnings_ledger')->insert([
                'ledger_ref'          => $ledgerRef,
                'gift_transaction_id' => $giftTransactionId,
                'withdrawal_id'       => null,
                'sender_id'           => $senderId,
                'recipient_id'        => $receiverId,
                'recipient_role'      => 'host',
                'gift_id'             => $giftId,
                'quantity'            => max(1, $quantity),
                'entry_type'          => 'gift_credit',
                'diamond_value'       => $grossCoins,
                'commission_percent'  => $platformPct,
                'commission_diamonds' => $platformCoins,
                'net_diamonds'        => $hostNetCoins,
                'conversion_rate'     => $convRate,
                'rcoins_amount'       => $hostDiamonds,
                'balance_after'       => $newAvailable,
                'live_room_id'        => $liveRoomId,
                'note'                => "Host {$hostSharePct}% / Platform {$platformPct}% split",
                'created_at'          => now(),
                'updated_at'          => now(),
            ]);

            // Record platform revenue & host split in host_earnings when user has a hosts profile
            if (Schema::hasTable('host_earnings') && Schema::hasTable('hosts')) {
                $hostRow = DB::table('hosts')->where('user_id', $receiverId)->first();
                if ($hostRow) {
                    DB::table('host_earnings')->insert([
                        'earning_reference'            => 'HE-' . strtoupper(Str::random(10)),
                        'host_id'                      => $hostRow->id,
                        'user_id'                      => $receiverId,
                        'host_type_snapshot'           => !empty($hostRow->agency_id) ? 'agency' : 'independent',
                        'agency_id_snapshot'           => $hostRow->agency_id ?? null,
                        'source_type'                  => 'gift_transaction',
                        'source_id'                    => $giftTransactionId,
                        'gross_coins'                  => $grossCoins,
                        'distributable_amount'         => $grossCoins,
                        'host_percentage_snapshot'     => $hostSharePct,
                        'agency_percentage_snapshot'   => 0,
                        'platform_percentage_snapshot' => $platformPct,
                        'host_amount'                  => $hostDiamonds,
                        'agency_amount'                => 0,
                        'platform_amount'              => $platformCoins,
                        'currency'                     => 'DIAMONDS',
                        'status'                       => 'credited',
                        'meta'                         => json_encode(['sender_id' => $senderId, 'gift_id' => $giftId, 'qty' => $quantity]),
                        'created_at'                   => now(),
                        'updated_at'                   => now(),
                    ]);
                }
            }

            // Recalculate Host Charm Level & evaluate achievements
            $charm = self::recalculateCharmLevel($receiverId);
            self::evaluateAchievements($receiverId);
            self::evaluateAchievements($senderId);

            LiveSyncService::bump(['gifts', 'wallet', 'leaderboard', 'hosts']);

            return [
                'status'           => true,
                'ledger_ref'       => $ledgerRef,
                'gross_coins'      => $grossCoins,
                'host_share_pct'   => $hostSharePct,
                'platform_pct'     => $platformPct,
                'host_diamonds'    => $hostDiamonds,
                'platform_revenue' => $platformCoins,
                'available_after'  => $newAvailable,
                'charm_level'      => $charm['level'],
            ];
        });
    }

    /**
     * Atomically refund & reverse a Gift Transaction:
     * - Refunds Viewer Coins (immutable coin_transactions entry)
     * - Reverses Host Diamonds (immutable creator_earnings_ledger reversal entry)
     * - Marks host_earnings & gift_transactions as refunded/reversed
     * - Recalculates Host Charm Level & Top Fans
     */
    public static function refundGiftTransaction(int $giftTransactionId, ?int $adminId = null, string $reason = 'Admin refund'): array
    {
        return DB::transaction(function () use ($giftTransactionId, $adminId, $reason) {
            $tx = DB::table('gift_transactions')->where('id', $giftTransactionId)->lockForUpdate()->first();
            if (!$tx) {
                return ['status' => false, 'message' => 'Gift transaction not found'];
            }
            if (in_array(strtolower((string) $tx->status), ['refunded', 'reversed'], true)) {
                return ['status' => false, 'message' => 'Gift transaction already refunded'];
            }

            $grossCoins = (int) ($tx->total_coins ?: $tx->coins_spent ?: 0);
            $senderId = (int) $tx->sender_id;
            $receiverId = (int) $tx->receiver_id;

            // 1. Mark gift_transaction as refunded
            DB::table('gift_transactions')->where('id', $giftTransactionId)->update([
                'status'     => 'refunded',
                'updated_at' => now(),
            ]);

            // 2. Refund Viewer Coin Wallet
            $sender = User::where('id', $senderId)->lockForUpdate()->first();
            if ($sender && $grossCoins > 0) {
                $newCoins = ((int) $sender->coins) + $grossCoins;
                $sender->coins = $newCoins;
                $sender->save();

                if (Schema::hasTable('wallets')) {
                    DB::table('wallets')->where('user_id', $senderId)->update([
                        'balance'    => $newCoins,
                        'updated_at' => now(),
                    ]);
                }

                if (Schema::hasTable('coin_transactions')) {
                    DB::table('coin_transactions')->insert([
                        'user_id'      => $senderId,
                        'type'         => 'gift_refund',
                        'amount'       => $grossCoins,
                        'balance_after'=> $newCoins,
                        'description'  => "Gift Refund (#{$giftTransactionId}): {$reason}",
                        'reference_id' => 'REF-' . $giftTransactionId,
                        'created_at'   => now(),
                        'updated_at'   => now(),
                    ]);
                }
            }

            // 3. Reverse Host Earnings Ledger & Wallet
            $origLedger = DB::table('creator_earnings_ledger')
                ->where('gift_transaction_id', $giftTransactionId)
                ->where('entry_type', 'gift_credit')
                ->first();

            $reversedDiamonds = 0.0;
            if ($origLedger) {
                $reversedDiamonds = (float) $origLedger->rcoins_amount;
                $wallet = self::ensureHostWallet($receiverId);
                $newAvailable = max(0, round(((float) $wallet->available_rcoins) - $reversedDiamonds, 2));
                $newLifetime = max(0, round(((float) $wallet->total_lifetime_rcoins) - $reversedDiamonds, 2));
                $newCount = max(0, ((int) $wallet->total_gifts_received) - max(1, (int) $tx->quantity));

                DB::table('creator_earnings_wallets')->where('user_id', $receiverId)->update([
                    'available_rcoins'      => $newAvailable,
                    'total_lifetime_rcoins' => $newLifetime,
                    'total_gifts_received'  => $newCount,
                    'updated_at'            => now(),
                ]);

                DB::table('creator_earnings_ledger')->insert([
                    'ledger_ref'          => 'REV-' . strtoupper(Str::random(10)),
                    'gift_transaction_id' => $giftTransactionId,
                    'sender_id'           => $senderId,
                    'recipient_id'        => $receiverId,
                    'recipient_role'      => 'host',
                    'gift_id'             => $tx->gift_id,
                    'quantity'            => $tx->quantity,
                    'entry_type'          => 'gift_refund_reversal',
                    'diamond_value'       => -$grossCoins,
                    'commission_percent'  => $origLedger->commission_percent,
                    'commission_diamonds' => -(float) $origLedger->commission_diamonds,
                    'net_diamonds'        => -(float) $origLedger->net_diamonds,
                    'conversion_rate'     => $origLedger->conversion_rate,
                    'rcoins_amount'       => -$reversedDiamonds,
                    'balance_after'       => $newAvailable,
                    'live_room_id'        => $tx->live_room_id,
                    'note'                => "Reversed by Admin #" . ($adminId ?? 0) . ": {$reason}",
                    'created_at'          => now(),
                    'updated_at'          => now(),
                ]);
            }

            if (Schema::hasTable('host_earnings')) {
                DB::table('host_earnings')
                    ->where('source_type', 'gift_transaction')
                    ->where('source_id', $giftTransactionId)
                    ->update(['status' => 'reversed', 'updated_at' => now()]);
            }

            // 4. Recalculate Charm Level
            $charm = self::recalculateCharmLevel($receiverId);
            LiveSyncService::bump(['gifts', 'wallet', 'leaderboard', 'hosts']);

            return [
                'status'            => true,
                'refunded_coins'    => $grossCoins,
                'reversed_diamonds' => $reversedDiamonds,
                'new_charm_level'   => $charm['level'],
            ];
        });
    }

    /**
     * Recalculate a user's Charm Level from eligible (non-refunded) gift transactions
     * against Admin-configurable charm_level_settings.
     */
    public static function recalculateCharmLevel(int $userId): array
    {
        $eligiblePoints = (int) DB::table('gift_transactions')
            ->where('receiver_id', $userId)
            ->whereNotIn('status', ['refunded', 'reversed', 'failed', 'cancelled'])
            ->sum('total_coins');

        $levels = DB::table('charm_level_settings')
            ->orderBy('required_coins', 'asc')
            ->orderBy('level', 'asc')
            ->get();

        $current = null;
        $next = null;
        foreach ($levels as $lvl) {
            if ($eligiblePoints >= (int) $lvl->required_coins) {
                $current = $lvl;
            } elseif ($next === null) {
                $next = $lvl;
            }
        }

        $levelNum = (int) ($current->level ?? 1);
        User::where('id', $userId)->update([
            'charm_level'    => $levelNum,
            'received_coins' => $eligiblePoints,
        ]);

        $nextReq = $next ? (int) $next->required_coins : (int) ($current->required_coins ?? 0);
        $curReq = (int) ($current->required_coins ?? 0);
        $progressRatio = ($next && $nextReq > $curReq)
            ? min(1.0, max(0.0, ($eligiblePoints - $curReq) / ($nextReq - $curReq)))
            : 1.0;

        return [
            'level'           => $levelNum,
            'title'           => $current->title ?? ('Charm LV' . $levelNum),
            'badge_icon'      => $current->badge_icon ?? '💎',
            'badge_color'     => $current->badge_color ?? '#8B5CF6',
            'current_points'  => $eligiblePoints,
            'next_level'      => $next ? (int) $next->level : null,
            'next_title'      => $next->title ?? null,
            'required_points' => $nextReq,
            'progress_ratio'  => round($progressRatio, 4),
        ];
    }

    /**
     * Evaluate and unlock eligible achievements from real DB activity.
     */
    public static function evaluateAchievements(int $userId): void
    {
        if (!Schema::hasTable('achievement_definitions') || !Schema::hasTable('user_achievements')) {
            return;
        }

        $defs = DB::table('achievement_definitions')->where('is_active', true)->get();
        if ($defs->isEmpty()) return;

        $giftsReceived = (int) DB::table('gift_transactions')
            ->where('receiver_id', $userId)
            ->whereNotIn('status', ['refunded', 'reversed', 'failed', 'cancelled'])
            ->sum('quantity');

        $giftsSent = (int) DB::table('gift_transactions')
            ->where('sender_id', $userId)
            ->whereNotIn('status', ['refunded', 'reversed', 'failed', 'cancelled'])
            ->sum('quantity');

        $closeFriends = Schema::hasTable('close_friend_relationships')
            ? (int) DB::table('close_friend_relationships')
                ->where('status', 'active')
                ->where(fn ($q) => $q->where('host_user_id', $userId)->orWhere('friend_user_id', $userId))
                ->count()
            : 0;

        $charmLevel = (int) (User::where('id', $userId)->value('charm_level') ?? 1);

        foreach ($defs as $def) {
            $progress = match ($def->requirement_type) {
                'gifts_received_count' => $giftsReceived,
                'gifts_sent_count'     => $giftsSent,
                'close_friends_count', 'relationships_count' => $closeFriends,
                'charm_level'          => $charmLevel,
                default                => 0,
            };

            $existing = DB::table('user_achievements')
                ->where('user_id', $userId)
                ->where('achievement_id', $def->id)
                ->first();

            $isUnlocked = $progress >= (int) $def->requirement_value;

            if (!$existing) {
                DB::table('user_achievements')->insert([
                    'user_id'        => $userId,
                    'achievement_id' => $def->id,
                    'progress_value' => $progress,
                    'unlocked_at'    => $isUnlocked ? now() : null,
                    'reward_claimed' => false,
                    'created_at'     => now(),
                    'updated_at'     => now(),
                ]);
            } else {
                DB::table('user_achievements')->where('id', $existing->id)->update([
                    'progress_value' => $progress,
                    'unlocked_at'    => $existing->unlocked_at ?: ($isUnlocked ? now() : null),
                    'updated_at'     => now(),
                ]);
            }
        }
    }
}
