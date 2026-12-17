<?php

namespace App\Services\HostAgency;

use App\Models\Agency;
use App\Models\AgencyEarning;
use App\Models\CommissionConfig;
use App\Models\Host;
use App\Models\HostAgencyAuditLog;
use App\Models\HostDailyStatistic;
use App\Models\HostEarning;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CommissionEngineService
{
    public function __construct(
        protected WalletLedgerService $walletLedger
    ) {}

    /**
     * Resolve effective commission split for a given Host.
     * STRICT RULE: Independent Hosts ALWAYS have 0% Agency share.
     *
     * @return array{
     *     config_id: ?int,
     *     host_type: string,
     *     agency_id: ?int,
     *     host_percentage: float,
     *     agency_percentage: float,
     *     platform_percentage: float,
     *     coin_to_currency_rate: float,
     *     currency: string
     * }
     */
    public function resolveEffectiveCommission(Host $host): array
    {
        $isAgencyHost = ($host->host_type === 'agency' && !empty($host->agency_id));
        $agency = $isAgencyHost ? Agency::find($host->agency_id) : null;

        // If agency was somehow terminated/deleted, treat as independent for safety
        if ($isAgencyHost && !$agency) {
            $isAgencyHost = false;
        }

        // Priority: Host's assigned config -> Agency's assigned config -> Global Default config
        $config = null;
        if ($host->commission_config_id) {
            $config = CommissionConfig::active()->find($host->commission_config_id);
        }
        if (!$config && $isAgencyHost && $agency && $agency->commission_config_id) {
            $config = CommissionConfig::active()->find($agency->commission_config_id);
        }
        if (!$config) {
            $scope = $isAgencyHost ? 'global_agency' : 'global_independent';
            $config = CommissionConfig::active()
                ->where('scope', $scope)
                ->orderByDesc('is_default')
                ->latest('id')
                ->first();
        }

        $coinRate = $config ? (float) $config->coin_to_currency_rate : 0.1000;
        $currency = $config ? $config->currency : 'BDT';

        if (!$isAgencyHost) {
            // INDEPENDENT HOST: Agency percentage MUST be 0.00
            $hostPct = $host->custom_host_percentage !== null
                ? (float) $host->custom_host_percentage
                : ($config ? (float) $config->host_percentage : 70.00);
            $hostPct = max(0.0, min(100.0, $hostPct));
            $agencyPct = 0.00;
            $platformPct = round(max(0.0, 100.0 - $hostPct), 2);

            return [
                'config_id'             => $config?->id,
                'host_type'             => 'independent',
                'agency_id'             => null,
                'host_percentage'       => round($hostPct, 2),
                'agency_percentage'     => 0.00,
                'platform_percentage'   => $platformPct,
                'coin_to_currency_rate' => $coinRate,
                'currency'              => $currency,
            ];
        }

        // AGENCY HOST: Host + Agency + Platform = 100%
        $hostPct = $host->custom_host_percentage !== null
            ? (float) $host->custom_host_percentage
            : ($config ? (float) $config->host_percentage : 60.00);

        $agencyPct = $agency->custom_agency_percentage !== null
            ? (float) $agency->custom_agency_percentage
            : ($config ? (float) $config->agency_percentage : 10.00);

        // Guard against percentages exceeding 100%
        if (($hostPct + $agencyPct) > 100.0) {
            $agencyPct = max(0.0, round(100.0 - $hostPct, 2));
        }

        $platformPct = round(max(0.0, 100.0 - $hostPct - $agencyPct), 2);

        return [
            'config_id'             => $config?->id,
            'host_type'             => 'agency',
            'agency_id'             => $agency->id,
            'host_percentage'       => round($hostPct, 2),
            'agency_percentage'     => round($agencyPct, 2),
            'platform_percentage'   => $platformPct,
            'coin_to_currency_rate' => $coinRate,
            'currency'              => $currency,
        ];
    }

    /**
     * Record & distribute earnings for a receiver user (if they are an ACTIVE registered Host).
     * Strictly idempotent via unique (source_type, source_id) — safe against duplicate execution.
     * Never throws to break existing gifting flows when wrapped by callers.
     */
    public function processEarningForReceiver(
        int $receiverUserId,
        int $grossCoins,
        string $sourceType,
        int $sourceId,
        array $meta = []
    ): ?HostEarning {
        if ($grossCoins <= 0 || $sourceId <= 0) {
            return null;
        }

        // Only registered ACTIVE hosts participate in Host & Agency earnings
        $host = Host::where('user_id', $receiverUserId)
            ->where('status', 'active')
            ->first();

        if (!$host) {
            return null;
        }

        // Fast idempotency check
        $existing = HostEarning::where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->first();

        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($host, $grossCoins, $sourceType, $sourceId, $meta) {
            // Re-check inside transaction
            $existing = HostEarning::where('source_type', $sourceType)
                ->where('source_id', $sourceId)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return $existing;
            }

            $split = $this->resolveEffectiveCommission($host);
            $distributable = round($grossCoins * $split['coin_to_currency_rate'], 4);
            $hostAmount = round($distributable * ($split['host_percentage'] / 100), 4);
            $agencyAmount = $split['host_type'] === 'agency'
                ? round($distributable * ($split['agency_percentage'] / 100), 4)
                : 0.0000;
            $platformAmount = round(max(0, $distributable - $hostAmount - $agencyAmount), 4);

            $earningRef = 'ERN-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(6));

            $hostEarning = HostEarning::create([
                'earning_reference'            => $earningRef,
                'host_id'                      => $host->id,
                'user_id'                      => $host->user_id,
                'host_type_snapshot'           => $split['host_type'],
                'agency_id_snapshot'           => $split['agency_id'],
                'commission_config_id'         => $split['config_id'],
                'source_type'                  => $sourceType,
                'source_id'                    => $sourceId,
                'gross_coins'                  => $grossCoins,
                'distributable_amount'         => $distributable,
                'host_percentage_snapshot'     => $split['host_percentage'],
                'agency_percentage_snapshot'   => $split['agency_percentage'],
                'platform_percentage_snapshot' => $split['platform_percentage'],
                'host_amount'                  => $hostAmount,
                'agency_amount'                => $agencyAmount,
                'platform_amount'              => $platformAmount,
                'currency'                     => $split['currency'],
                'status'                       => 'credited',
                'meta'                         => $meta,
            ]);

            // Credit Host Wallet
            if ($hostAmount > 0) {
                $this->walletLedger->credit(
                    'host',
                    $host->id,
                    $hostAmount,
                    'gift_earning',
                    "Host earning ({$split['host_percentage']}%) from {$sourceType} #{$sourceId} ({$grossCoins} coins)",
                    'host_earning',
                    $hostEarning->id,
                    $split['currency']
                );
            }

            // Credit Agency Wallet ONLY if Agency Host AND agencyAmount > 0
            if ($split['host_type'] === 'agency' && $split['agency_id'] && $agencyAmount > 0) {
                $agencyEarning = AgencyEarning::create([
                    'agency_id'             => $split['agency_id'],
                    'host_id'               => $host->id,
                    'host_earning_id'       => $hostEarning->id,
                    'gross_coins'           => $grossCoins,
                    'commission_percentage' => $split['agency_percentage'],
                    'commission_amount'     => $agencyAmount,
                    'currency'              => $split['currency'],
                    'status'                => 'credited',
                ]);

                $this->walletLedger->credit(
                    'agency',
                    (int) $split['agency_id'],
                    $agencyAmount,
                    'agency_commission',
                    "Agency commission ({$split['agency_percentage']}%) from Host {$host->host_code} ({$grossCoins} coins)",
                    'agency_earning',
                    $agencyEarning->id,
                    $split['currency']
                );
            }

            // Credit Platform Revenue Wallet
            if ($platformAmount > 0) {
                $this->walletLedger->credit(
                    'platform',
                    0,
                    $platformAmount,
                    'platform_revenue',
                    "Platform share ({$split['platform_percentage']}%) from Host {$host->host_code} ({$sourceType} #{$sourceId})",
                    'host_earning',
                    $hostEarning->id,
                    $split['currency']
                );
            }

            // Update Host aggregate counters & Daily Statistics
            $host->increment('total_received_gifts_coins', $grossCoins);

            $today = now()->toDateString();
            $daily = HostDailyStatistic::firstOrCreate(
                ['host_id' => $host->id, 'stat_date' => $today],
                [
                    'live_sessions_count'  => 0,
                    'live_seconds'         => 0,
                    'party_seconds'        => 0,
                    'valid_live_seconds'   => 0,
                    'gifts_received_coins' => 0,
                    'host_earnings'        => 0,
                    'agency_commission'    => 0,
                ]
            );
            $daily->increment('gifts_received_coins', $grossCoins);
            $daily->host_earnings = round((float) $daily->host_earnings + $hostAmount, 4);
            $daily->agency_commission = round((float) $daily->agency_commission + $agencyAmount, 4);
            $daily->save();

            // Suspicious high-value single transaction alert (Fraud Detection)
            if ($grossCoins >= 50000) {
                HostAgencyAuditLog::log(
                    'fraud',
                    'high_value_gift_earning',
                    "High-value gift earning ({$grossCoins} coins / {$distributable} {$split['currency']}) credited to Host {$host->host_code}",
                    'host_earning',
                    $hostEarning->id,
                    null,
                    ['gross_coins' => $grossCoins, 'host_amount' => $hostAmount, 'agency_amount' => $agencyAmount],
                    'warning'
                );
            }

            return $hostEarning;
        });
    }
}
