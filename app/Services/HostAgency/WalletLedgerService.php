<?php

namespace App\Services\HostAgency;

use App\Models\HostAgencyWallet;
use App\Models\HostAgencyWalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class WalletLedgerService
{
    public function getOrCreateWallet(string $ownerType, int $ownerId, string $currency = 'BDT'): HostAgencyWallet
    {
        return HostAgencyWallet::firstOrCreate(
            [
                'owner_type' => $ownerType,
                'owner_id'   => $ownerId,
                'currency'   => $currency,
            ],
            [
                'total_earnings'    => 0,
                'available_balance' => 0,
                'pending_balance'   => 0,
                'locked_balance'    => 0,
                'total_withdrawals' => 0,
                'total_bonuses'     => 0,
                'total_adjustments' => 0,
            ]
        );
    }

    /**
     * Atomically credit a wallet and write an immutable ledger entry.
     */
    public function credit(
        string $ownerType,
        int $ownerId,
        float $amount,
        string $transactionType,
        string $description,
        ?string $sourceType = null,
        ?int $sourceId = null,
        string $currency = 'BDT',
        ?int $createdBy = null,
        bool $isBonus = false
    ): HostAgencyWalletTransaction {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Credit amount must be greater than zero.');
        }

        return DB::transaction(function () use (
            $ownerType,
            $ownerId,
            $amount,
            $transactionType,
            $description,
            $sourceType,
            $sourceId,
            $currency,
            $createdBy,
            $isBonus
        ) {
            $wallet = $this->getOrCreateWallet($ownerType, $ownerId, $currency);
            $wallet = HostAgencyWallet::where('id', $wallet->id)->lockForUpdate()->firstOrFail();

            $newAvailable = round((float) $wallet->available_balance + $amount, 4);
            $wallet->available_balance = $newAvailable;

            if ($isBonus) {
                $wallet->total_bonuses = round((float) $wallet->total_bonuses + $amount, 4);
                $wallet->total_earnings = round((float) $wallet->total_earnings + $amount, 4);
            } elseif ($transactionType === 'adjustment_credit') {
                $wallet->total_adjustments = round((float) $wallet->total_adjustments + $amount, 4);
            } elseif ($transactionType !== 'withdrawal_refund') {
                $wallet->total_earnings = round((float) $wallet->total_earnings + $amount, 4);
            }

            $wallet->save();

            return HostAgencyWalletTransaction::create([
                'wallet_id'             => $wallet->id,
                'transaction_reference' => $this->generateReference('TXN'),
                'transaction_type'      => $transactionType,
                'source_type'           => $sourceType,
                'source_id'             => $sourceId,
                'credit'                => round($amount, 4),
                'debit'                 => 0,
                'balance_after'         => $newAvailable,
                'status'                => 'completed',
                'description'           => $description,
                'created_by'            => $createdBy,
            ]);
        });
    }

    /**
     * Lock available funds for a withdrawal request to prevent multiple withdrawals from the same balance.
     */
    public function lockForWithdrawal(
        HostAgencyWallet $wallet,
        float $amount,
        string $description,
        ?int $withdrawalId = null,
        ?int $createdBy = null
    ): HostAgencyWalletTransaction {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Lock amount must be greater than zero.');
        }

        return DB::transaction(function () use ($wallet, $amount, $description, $withdrawalId, $createdBy) {
            $lockedWallet = HostAgencyWallet::where('id', $wallet->id)->lockForUpdate()->firstOrFail();

            if ((float) $lockedWallet->available_balance < $amount) {
                throw new InvalidArgumentException('Insufficient available balance for withdrawal.');
            }

            $lockedWallet->available_balance = round((float) $lockedWallet->available_balance - $amount, 4);
            $lockedWallet->locked_balance = round((float) $lockedWallet->locked_balance + $amount, 4);
            $lockedWallet->save();

            return HostAgencyWalletTransaction::create([
                'wallet_id'             => $lockedWallet->id,
                'transaction_reference' => $this->generateReference('WLOCK'),
                'transaction_type'      => 'withdrawal_lock',
                'source_type'           => 'host_agency_withdrawal',
                'source_id'             => $withdrawalId,
                'credit'                => 0,
                'debit'                 => round($amount, 4),
                'balance_after'         => (float) $lockedWallet->available_balance,
                'status'                => 'completed',
                'description'           => $description,
                'created_by'            => $createdBy,
            ]);
        });
    }

    /**
     * Finalize a locked withdrawal as PAID.
     */
    public function finalizeWithdrawal(
        HostAgencyWallet $wallet,
        float $amount,
        string $description,
        int $withdrawalId,
        ?int $createdBy = null
    ): HostAgencyWalletTransaction {
        return DB::transaction(function () use ($wallet, $amount, $description, $withdrawalId, $createdBy) {
            $lockedWallet = HostAgencyWallet::where('id', $wallet->id)->lockForUpdate()->firstOrFail();

            $lockedWallet->locked_balance = max(0, round((float) $lockedWallet->locked_balance - $amount, 4));
            $lockedWallet->total_withdrawals = round((float) $lockedWallet->total_withdrawals + $amount, 4);
            $lockedWallet->save();

            return HostAgencyWalletTransaction::create([
                'wallet_id'             => $lockedWallet->id,
                'transaction_reference' => $this->generateReference('WPAID'),
                'transaction_type'      => 'withdrawal_paid',
                'source_type'           => 'host_agency_withdrawal',
                'source_id'             => $withdrawalId,
                'credit'                => 0,
                'debit'                 => 0,
                'balance_after'         => (float) $lockedWallet->available_balance,
                'status'                => 'completed',
                'description'           => $description,
                'created_by'            => $createdBy,
            ]);
        });
    }

    /**
     * Refund a rejected/cancelled withdrawal back from locked_balance to available_balance.
     */
    public function refundWithdrawal(
        HostAgencyWallet $wallet,
        float $amount,
        string $description,
        int $withdrawalId,
        ?int $createdBy = null
    ): HostAgencyWalletTransaction {
        return DB::transaction(function () use ($wallet, $amount, $description, $withdrawalId, $createdBy) {
            $lockedWallet = HostAgencyWallet::where('id', $wallet->id)->lockForUpdate()->firstOrFail();

            $lockedWallet->locked_balance = max(0, round((float) $lockedWallet->locked_balance - $amount, 4));
            $lockedWallet->available_balance = round((float) $lockedWallet->available_balance + $amount, 4);
            $lockedWallet->save();

            return HostAgencyWalletTransaction::create([
                'wallet_id'             => $lockedWallet->id,
                'transaction_reference' => $this->generateReference('WREF'),
                'transaction_type'      => 'withdrawal_refund',
                'source_type'           => 'host_agency_withdrawal',
                'source_id'             => $withdrawalId,
                'credit'                => round($amount, 4),
                'debit'                 => 0,
                'balance_after'         => (float) $lockedWallet->available_balance,
                'status'                => 'completed',
                'description'           => $description,
                'created_by'            => $createdBy,
            ]);
        });
    }

    protected function generateReference(string $prefix): string
    {
        return $prefix . '-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(6));
    }
}
