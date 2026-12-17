<?php

namespace App\Services\HostAgency;

use App\Models\HostAgencyAuditLog;
use App\Models\HostAgencyWithdrawal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class WithdrawalService
{
    public function __construct(
        protected WalletLedgerService $walletLedger
    ) {}

    /**
     * Create a withdrawal request and atomically lock funds so double-withdrawal is impossible.
     */
    public function createRequest(
        string $ownerType,
        int $ownerId,
        int $userId,
        float $amount,
        string $paymentMethod,
        string $accountNumber,
        ?string $accountHolderName = null,
        ?string $requestNote = null,
        array $paymentDetails = [],
        string $currency = 'BDT'
    ): HostAgencyWithdrawal {
        if (!in_array($ownerType, ['host', 'agency'], true)) {
            throw new InvalidArgumentException('Invalid owner type.');
        }

        if ($amount <= 0) {
            throw new InvalidArgumentException('Withdrawal amount must be greater than zero.');
        }

        return DB::transaction(function () use (
            $ownerType,
            $ownerId,
            $userId,
            $amount,
            $paymentMethod,
            $accountNumber,
            $accountHolderName,
            $requestNote,
            $paymentDetails,
            $currency
        ) {
            $wallet = $this->walletLedger->getOrCreateWallet($ownerType, $ownerId, $currency);

            $withdrawal = HostAgencyWithdrawal::create([
                'withdrawal_reference' => 'WD-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(5)),
                'owner_type'           => $ownerType,
                'owner_id'             => $ownerId,
                'user_id'              => $userId,
                'wallet_id'            => $wallet->id,
                'amount'               => round($amount, 4),
                'currency'             => $currency,
                'payment_method'       => $paymentMethod,
                'account_number'       => $accountNumber,
                'account_holder_name'  => $accountHolderName,
                'payment_details'      => $paymentDetails,
                'request_note'         => $requestNote,
                'status'               => 'pending',
            ]);

            // Atomically lock funds from available_balance -> locked_balance
            $this->walletLedger->lockForWithdrawal(
                $wallet,
                $amount,
                "Locked for {$ownerType} withdrawal {$withdrawal->withdrawal_reference}",
                $withdrawal->id,
                $userId
            );

            HostAgencyAuditLog::log(
                'withdrawal',
                'withdrawal_requested',
                ucfirst($ownerType) . " #{$ownerId} requested withdrawal of {$amount} {$currency} via {$paymentMethod}",
                'host_agency_withdrawal',
                $withdrawal->id,
                null,
                ['amount' => $amount, 'method' => $paymentMethod, 'reference' => $withdrawal->withdrawal_reference],
                'info',
                $userId
            );

            return $withdrawal;
        });
    }

    /**
     * Admin approves & marks withdrawal as Paid (or Approved/Processing).
     */
    public function approveAndPay(
        HostAgencyWithdrawal $withdrawal,
        int $adminUserId,
        ?string $transactionReference = null,
        ?string $adminNote = null,
        string $targetStatus = 'paid'
    ): HostAgencyWithdrawal {
        return DB::transaction(function () use ($withdrawal, $adminUserId, $transactionReference, $adminNote, $targetStatus) {
            $locked = HostAgencyWithdrawal::where('id', $withdrawal->id)->lockForUpdate()->firstOrFail();

            if (in_array($locked->status, ['paid', 'rejected', 'cancelled'], true)) {
                throw new InvalidArgumentException("Withdrawal {$locked->withdrawal_reference} is already finalized ({$locked->status}).");
            }

            $oldStatus = $locked->status;
            $locked->status = $targetStatus;
            $locked->transaction_reference = $transactionReference ?: $locked->transaction_reference;
            $locked->admin_note = $adminNote;
            $locked->reviewed_by = $adminUserId;
            $locked->reviewed_at = now();

            if ($targetStatus === 'paid') {
                $locked->paid_at = now();
                $this->walletLedger->finalizeWithdrawal(
                    $locked->wallet,
                    (float) $locked->amount,
                    "Paid withdrawal {$locked->withdrawal_reference}" . ($transactionReference ? " (Ref: {$transactionReference})" : ''),
                    $locked->id,
                    $adminUserId
                );
            }

            $locked->save();

            HostAgencyAuditLog::log(
                'withdrawal',
                'withdrawal_' . $targetStatus,
                "Admin marked withdrawal {$locked->withdrawal_reference} as {$targetStatus}",
                'host_agency_withdrawal',
                $locked->id,
                ['status' => $oldStatus],
                ['status' => $targetStatus, 'transaction_reference' => $transactionReference],
                'info',
                $adminUserId
            );

            return $locked;
        });
    }

    /**
     * Reject or cancel a pending withdrawal and refund locked balance back to available_balance.
     */
    public function rejectOrCancel(
        HostAgencyWithdrawal $withdrawal,
        int $actorUserId,
        string $reason,
        string $targetStatus = 'rejected'
    ): HostAgencyWithdrawal {
        return DB::transaction(function () use ($withdrawal, $actorUserId, $reason, $targetStatus) {
            $locked = HostAgencyWithdrawal::where('id', $withdrawal->id)->lockForUpdate()->firstOrFail();

            if (in_array($locked->status, ['paid', 'rejected', 'cancelled'], true)) {
                throw new InvalidArgumentException("Withdrawal {$locked->withdrawal_reference} cannot be {$targetStatus} (current: {$locked->status}).");
            }

            $oldStatus = $locked->status;
            $locked->status = $targetStatus;
            $locked->admin_note = $reason;
            $locked->reviewed_by = $actorUserId;
            $locked->reviewed_at = now();
            $locked->save();

            $this->walletLedger->refundWithdrawal(
                $locked->wallet,
                (float) $locked->amount,
                "Refunded {$targetStatus} withdrawal {$locked->withdrawal_reference}: {$reason}",
                $locked->id,
                $actorUserId
            );

            HostAgencyAuditLog::log(
                'withdrawal',
                'withdrawal_' . $targetStatus,
                "Withdrawal {$locked->withdrawal_reference} {$targetStatus}. Refunded {$locked->amount} {$locked->currency}.",
                'host_agency_withdrawal',
                $locked->id,
                ['status' => $oldStatus],
                ['status' => $targetStatus, 'reason' => $reason],
                'warning',
                $actorUserId
            );

            return $locked;
        });
    }
}
