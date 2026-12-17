<?php

namespace App\Services\HostAgency;

use App\Models\Agency;
use App\Models\Host;
use App\Models\HostAgencyAuditLog;
use App\Models\HostAgencyHistory;
use App\Models\HostApplication;
use App\Models\HostBonus;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class HostLifecycleService
{
    public function __construct(
        protected WalletLedgerService $walletLedger
    ) {}

    /**
     * Create or activate a Host (Agency Host or Independent Host).
     * Strictly enforces Dual Host rules:
     * - host_type === 'agency' => agency_id REQUIRED
     * - host_type === 'independent' => agency_id MUST BE NULL
     */
    public function createOrActivateHost(array $data, int $adminUserId): Host
    {
        $hostType = $data['host_type'] ?? 'independent';
        $agencyId = $hostType === 'agency' ? ($data['agency_id'] ?? null) : null;

        if ($hostType === 'agency' && empty($agencyId)) {
            throw new InvalidArgumentException('Agency selection is mandatory when creating an Agency Host.');
        }

        if ($hostType === 'independent') {
            $agencyId = null;
        }

        return DB::transaction(function () use ($data, $hostType, $agencyId, $adminUserId) {
            $user = User::findOrFail($data['user_id']);

            $existingHost = Host::withTrashed()->where('user_id', $user->id)->first();
            if ($existingHost) {
                if ($existingHost->trashed()) {
                    $existingHost->restore();
                }

                $prevType = $existingHost->host_type;
                $prevAgency = $existingHost->agency_id;

                $existingHost->update([
                    'host_type'              => $hostType,
                    'agency_id'              => $agencyId,
                    'commission_config_id'   => $data['commission_config_id'] ?? $existingHost->commission_config_id,
                    'custom_host_percentage' => $data['custom_host_percentage'] ?? $existingHost->custom_host_percentage,
                    'daily_min_hours'        => $data['daily_min_hours'] ?? $existingHost->daily_min_hours,
                    'monthly_target_hours'   => $data['monthly_target_hours'] ?? $existingHost->monthly_target_hours,
                    'monthly_target_coins'   => $data['monthly_target_coins'] ?? $existingHost->monthly_target_coins,
                    'status'                 => 'active',
                    'approved_by'            => $adminUserId,
                    'approved_at'            => now(),
                    'suspension_reason'      => null,
                ]);

                $host = $existingHost;

                if ($prevType !== $hostType || $prevAgency !== $agencyId) {
                    HostAgencyHistory::create([
                        'host_id'              => $host->id,
                        'previous_host_type'   => $prevType,
                        'new_host_type'        => $hostType,
                        'previous_agency_id'   => $prevAgency,
                        'new_agency_id'        => $agencyId,
                        'requested_by_user_id' => $adminUserId,
                        'request_type'         => $hostType === 'independent' ? 'leave_to_independent' : 'agency_transfer',
                        'transfer_status'      => 'approved',
                        'approved_by'          => $adminUserId,
                        'approved_at'          => now(),
                        'effective_at'         => now(),
                        'reason'               => 'Updated by Admin',
                    ]);
                }
            } else {
                $host = Host::create([
                    'user_id'                => $user->id,
                    'host_code'              => Host::generateUniqueCode(),
                    'host_type'              => $hostType,
                    'agency_id'              => $agencyId,
                    'commission_config_id'   => $data['commission_config_id'] ?? null,
                    'custom_host_percentage' => $data['custom_host_percentage'] ?? null,
                    'recruitment_source'     => $data['recruitment_source'] ?? 'admin',
                    'status'                 => 'active',
                    'host_level'             => 1,
                    'daily_min_hours'        => $data['daily_min_hours'] ?? 2.00,
                    'monthly_target_hours'   => $data['monthly_target_hours'] ?? 60.00,
                    'monthly_target_coins'   => $data['monthly_target_coins'] ?? 0,
                    'joined_at'              => now(),
                    'approved_by'            => $adminUserId,
                    'approved_at'            => now(),
                ]);

                HostAgencyHistory::create([
                    'host_id'              => $host->id,
                    'previous_host_type'   => null,
                    'new_host_type'        => $hostType,
                    'previous_agency_id'   => null,
                    'new_agency_id'        => $agencyId,
                    'requested_by_user_id' => $adminUserId,
                    'request_type'         => 'initial_assignment',
                    'transfer_status'      => 'approved',
                    'approved_by'          => $adminUserId,
                    'approved_at'          => now(),
                    'effective_at'         => now(),
                    'reason'               => 'Initial Host Approval',
                ]);
            }

            // Ensure Host wallet exists
            $this->walletLedger->getOrCreateWallet('host', $host->id, 'BDT');

            HostAgencyAuditLog::log(
                'approval',
                'host_activated',
                "Host {$host->host_code} (User #{$user->id}) activated as {$hostType}" . ($agencyId ? " under Agency #{$agencyId}" : ' (Direct/Independent)'),
                'host',
                $host->id,
                null,
                ['host_type' => $hostType, 'agency_id' => $agencyId],
                'info',
                $adminUserId
            );

            return $host;
        });
    }

    /**
     * Approve a Host Application and create/activate the Host profile.
     */
    public function approveApplication(HostApplication $application, int $adminUserId, array $overrides = []): Host
    {
        return DB::transaction(function () use ($application, $adminUserId, $overrides) {
            $hostType = $overrides['host_type'] ?? $application->host_type;
            $agencyId = $hostType === 'agency'
                ? ($overrides['agency_id'] ?? $application->agency_id)
                : null;

            $host = $this->createOrActivateHost([
                'user_id'                => $application->user_id,
                'host_type'              => $hostType,
                'agency_id'              => $agencyId,
                'commission_config_id'   => $overrides['commission_config_id'] ?? null,
                'custom_host_percentage' => $overrides['custom_host_percentage'] ?? null,
                'recruitment_source'     => $application->recruitment_source,
            ], $adminUserId);

            $application->update([
                'status'           => 'approved',
                'reviewed_by'      => $adminUserId,
                'reviewed_at'      => now(),
                'rejection_reason' => null,
            ]);

            return $host;
        });
    }

    /**
     * Approve a Host Agency Transfer or Host Type Conversion (Independent <-> Agency).
     * Historical earnings remain completely untouched.
     */
    public function approveTransfer(HostAgencyHistory $transfer, int $adminUserId): HostAgencyHistory
    {
        return DB::transaction(function () use ($transfer, $adminUserId) {
            $locked = HostAgencyHistory::where('id', $transfer->id)->lockForUpdate()->firstOrFail();

            if (in_array($locked->transfer_status, ['approved', 'rejected', 'cancelled'], true)) {
                throw new InvalidArgumentException('This transfer request is already processed.');
            }

            $host = Host::where('id', $locked->host_id)->lockForUpdate()->firstOrFail();

            $newType = $locked->new_host_type;
            $newAgencyId = $newType === 'agency' ? $locked->new_agency_id : null;

            if ($newType === 'agency' && empty($newAgencyId)) {
                throw new InvalidArgumentException('Target agency is required for Agency Host transfer.');
            }

            $oldSnapshot = ['host_type' => $host->host_type, 'agency_id' => $host->agency_id];

            $host->update([
                'host_type' => $newType,
                'agency_id' => $newAgencyId,
            ]);

            $locked->update([
                'transfer_status' => 'approved',
                'approved_by'     => $adminUserId,
                'approved_at'     => now(),
                'effective_at'    => now(),
            ]);

            HostAgencyAuditLog::log(
                'transfer',
                'host_transfer_approved',
                "Host {$host->host_code} transferred from {$oldSnapshot['host_type']} (Agency #{$oldSnapshot['agency_id']}) to {$newType} (Agency #{$newAgencyId})",
                'host',
                $host->id,
                $oldSnapshot,
                ['host_type' => $newType, 'agency_id' => $newAgencyId],
                'info',
                $adminUserId
            );

            return $locked;
        });
    }

    /**
     * Award and credit a Host Bonus into the Host's wallet.
     */
    public function approveAndCreditBonus(HostBonus $bonus, int $adminUserId): HostBonus
    {
        return DB::transaction(function () use ($bonus, $adminUserId) {
            $locked = HostBonus::where('id', $bonus->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'paid') {
                return $locked;
            }

            $this->walletLedger->credit(
                'host',
                $locked->host_id,
                (float) $locked->bonus_amount,
                'bonus',
                "Host Bonus ({$locked->bonus_type}): {$locked->title}",
                'host_bonus',
                $locked->id,
                $locked->currency,
                $adminUserId,
                true
            );

            $locked->update([
                'status'      => 'paid',
                'approved_by' => $adminUserId,
                'approved_at' => now(),
            ]);

            HostAgencyAuditLog::log(
                'financial',
                'host_bonus_paid',
                "Credited bonus of {$locked->bonus_amount} {$locked->currency} to Host #{$locked->host_id} ({$locked->title})",
                'host_bonus',
                $locked->id,
                null,
                ['amount' => $locked->bonus_amount, 'type' => $locked->bonus_type],
                'info',
                $adminUserId
            );

            return $locked;
        });
    }
}
