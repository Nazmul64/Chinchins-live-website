<?php

namespace App\Services;

use App\Models\CreatorEarningsLedger;
use App\Models\CreatorEarningsWallet;
use App\Models\CreatorWithdrawal;
use App\Models\MonetizationSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * International Standard Creator R-Coin Earnings & Withdrawal Ledger Service.
 *
 * Strictly separates:
 * - Diamonds = Viewer Spending Currency (users.coins / wallets.balance)
 * - R-Coins  = Creator Earning Currency (creator_earnings_wallets.available_rcoins)
 * - Withdrawals = Reserved financial process preventing double withdrawals.
 */
class CreatorEarningsService
{
    public function getOrCreateWallet(int $userId): CreatorEarningsWallet
    {
        return CreatorEarningsWallet::firstOrCreate(
            ['user_id' => $userId],
            [
                'available_rcoins'          => 0,
                'pending_withdrawal_rcoins' => 0,
                'total_lifetime_rcoins'     => 0,
                'total_withdrawn_rcoins'    => 0,
                'total_gifts_received'      => 0,
            ]
        );
    }

    /**
     * Atomically credit R-Coin earnings for a completed gift transaction.
     * Protected against double-crediting via UNIQUE(gift_transaction_id, entry_type).
     */
    public function creditGiftEarning(
        int $giftTransactionId,
        int $senderId,
        int $recipientId,
        string $recipientRole,
        int $giftId,
        int $quantity,
        float $diamondValue,
        ?string $liveRoomId = null
    ): array {
        $existing = CreatorEarningsLedger::where('gift_transaction_id', $giftTransactionId)
            ->where('entry_type', 'gift_earning')
            ->first();

        if ($existing) {
            return [
                'commission_diamonds' => (float) $existing->commission_diamonds,
                'net_diamonds'        => (float) $existing->net_diamonds,
                'rcoins_earned'       => (float) $existing->rcoins_amount,
                'ledger'              => $existing,
            ];
        }

        $settings = MonetizationSetting::current();
        $commissionPct = (float) $settings->platform_commission_percent;
        $conversionRate = (float) $settings->diamond_to_rcoin_rate;

        $commissionDiamonds = round($diamondValue * ($commissionPct / 100.0), 2);
        $netDiamonds = max(0, round($diamondValue - $commissionDiamonds, 2));
        $rcoinsEarned = round($netDiamonds * $conversionRate, 2);

        $wallet = CreatorEarningsWallet::where('user_id', $recipientId)->lockForUpdate()->first();
        if (!$wallet) {
            $this->getOrCreateWallet($recipientId);
            $wallet = CreatorEarningsWallet::where('user_id', $recipientId)->lockForUpdate()->first();
        }

        $wallet->available_rcoins = round((float) $wallet->available_rcoins + $rcoinsEarned, 2);
        $wallet->total_lifetime_rcoins = round((float) $wallet->total_lifetime_rcoins + $rcoinsEarned, 2);
        $wallet->total_gifts_received = (int) $wallet->total_gifts_received + $quantity;
        $wallet->save();

        // Sync recipient's received_coins counter (never touches spending `coins` balance!)
        User::where('id', $recipientId)->increment('received_coins', (int) round($rcoinsEarned));

        $ledger = CreatorEarningsLedger::create([
            'ledger_ref'          => 'ERN_' . strtoupper(Str::random(12)),
            'gift_transaction_id' => $giftTransactionId,
            'sender_id'           => $senderId,
            'recipient_id'        => $recipientId,
            'recipient_role'      => in_array($recipientRole, ['main_host', 'co_host'], true) ? $recipientRole : 'main_host',
            'gift_id'             => $giftId,
            'quantity'            => $quantity,
            'entry_type'          => 'gift_earning',
            'diamond_value'       => $diamondValue,
            'commission_percent'  => $commissionPct,
            'commission_diamonds' => $commissionDiamonds,
            'net_diamonds'        => $netDiamonds,
            'conversion_rate'     => $conversionRate,
            'rcoins_amount'       => $rcoinsEarned,
            'balance_after'       => $wallet->available_rcoins,
            'live_room_id'        => $liveRoomId,
            'note'                => "Gift earning ({$recipientRole})",
        ]);

        return [
            'commission_diamonds' => $commissionDiamonds,
            'net_diamonds'        => $netDiamonds,
            'rcoins_earned'       => $rcoinsEarned,
            'ledger'              => $ledger,
        ];
    }

    /**
     * Submit Creator R-Coin Withdrawal Request with atomic balance reservation.
     */
    public function requestWithdrawal(User $creator, array $data): CreatorWithdrawal
    {
        return DB::transaction(function () use ($creator, $data) {
            $settings = MonetizationSetting::current();
            $rcoins = round((float) $data['rcoins_amount'], 2);

            if ($rcoins < $settings->min_withdrawal_rcoins) {
                throw ValidationException::withMessages([
                    'rcoins_amount' => ["Minimum withdrawal is {$settings->min_withdrawal_rcoins} R-Coins."],
                ]);
            }
            if ($rcoins > $settings->max_withdrawal_rcoins) {
                throw ValidationException::withMessages([
                    'rcoins_amount' => ["Maximum withdrawal is {$settings->max_withdrawal_rcoins} R-Coins."],
                ]);
            }

            $this->getOrCreateWallet($creator->id);
            $wallet = CreatorEarningsWallet::where('user_id', $creator->id)->lockForUpdate()->first();

            if ((float) $wallet->available_rcoins < $rcoins) {
                throw ValidationException::withMessages([
                    'rcoins_amount' => ["Insufficient R-Coin balance. Available: {$wallet->available_rcoins}"],
                ]);
            }

            // Reserve amount immediately so double withdrawal is impossible
            $wallet->available_rcoins = round((float) $wallet->available_rcoins - $rcoins, 2);
            $wallet->pending_withdrawal_rcoins = round((float) $wallet->pending_withdrawal_rcoins + $rcoins, 2);
            $wallet->save();

            $payoutAmount = round($rcoins * (float) $settings->rcoin_to_currency_rate, 2);

            $withdrawal = CreatorWithdrawal::create([
                'reference_code'      => 'CWD' . strtoupper(Str::random(10)),
                'user_id'             => $creator->id,
                'rcoins_amount'       => $rcoins,
                'payout_amount'       => $payoutAmount,
                'currency_code'       => $creator->currency_code ?: 'BDT',
                'payment_method'      => trim((string) $data['payment_method']),
                'account_holder_name' => trim((string) $data['account_holder_name']),
                'account_number'      => trim((string) $data['account_number']),
                'status'              => 'pending',
            ]);

            CreatorEarningsLedger::create([
                'ledger_ref'     => 'WDR_' . strtoupper(Str::random(12)),
                'withdrawal_id'  => $withdrawal->id,
                'recipient_id'   => $creator->id,
                'recipient_role' => 'main_host',
                'entry_type'     => 'withdrawal_reserve',
                'rcoins_amount'  => -$rcoins,
                'balance_after'  => $wallet->available_rcoins,
                'note'           => "Reserved for withdrawal {$withdrawal->reference_code}",
            ]);

            return $withdrawal;
        });
    }

    /**
     * Admin transitions a Creator Withdrawal: pending -> approved -> processing -> completed | rejected
     */
    public function updateWithdrawalStatus(CreatorWithdrawal $withdrawal, string $newStatus, int $adminId, ?string $note = null): CreatorWithdrawal
    {
        return DB::transaction(function () use ($withdrawal, $newStatus, $adminId, $note) {
            $withdrawal = CreatorWithdrawal::where('id', $withdrawal->id)->lockForUpdate()->firstOrFail();
            if (in_array($withdrawal->status, ['completed', 'rejected'], true)) {
                throw ValidationException::withMessages(['status' => ['Withdrawal is already finalized.']]);
            }

            $wallet = CreatorEarningsWallet::where('user_id', $withdrawal->user_id)->lockForUpdate()->first();
            $rcoins = (float) $withdrawal->rcoins_amount;

            if ($newStatus === 'completed' && $wallet) {
                $wallet->pending_withdrawal_rcoins = max(0, round((float) $wallet->pending_withdrawal_rcoins - $rcoins, 2));
                $wallet->total_withdrawn_rcoins = round((float) $wallet->total_withdrawn_rcoins + $rcoins, 2);
                $wallet->save();

                CreatorEarningsLedger::create([
                    'ledger_ref'    => 'WDC_' . strtoupper(Str::random(12)),
                    'withdrawal_id' => $withdrawal->id,
                    'recipient_id'  => $withdrawal->user_id,
                    'entry_type'    => 'withdrawal_completed',
                    'rcoins_amount' => 0,
                    'balance_after' => $wallet->available_rcoins,
                    'note'          => "Withdrawal {$withdrawal->reference_code} completed",
                ]);
            } elseif ($newStatus === 'rejected' && $wallet) {
                $wallet->pending_withdrawal_rcoins = max(0, round((float) $wallet->pending_withdrawal_rcoins - $rcoins, 2));
                $wallet->available_rcoins = round((float) $wallet->available_rcoins + $rcoins, 2);
                $wallet->save();

                CreatorEarningsLedger::create([
                    'ledger_ref'    => 'WDF_' . strtoupper(Str::random(12)),
                    'withdrawal_id' => $withdrawal->id,
                    'recipient_id'  => $withdrawal->user_id,
                    'entry_type'    => 'withdrawal_refund',
                    'rcoins_amount' => $rcoins,
                    'balance_after' => $wallet->available_rcoins,
                    'note'          => "Refunded rejected withdrawal {$withdrawal->reference_code}",
                ]);
            }

            $withdrawal->update([
                'status'       => $newStatus,
                'admin_note'   => $note ?: $withdrawal->admin_note,
                'processed_by' => $adminId,
                'processed_at' => now(),
            ]);

            return $withdrawal->fresh();
        });
    }
}
