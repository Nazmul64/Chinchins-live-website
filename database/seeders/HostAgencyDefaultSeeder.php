<?php

namespace Database\Seeders;

use App\Models\CommissionConfig;
use App\Models\HostAgencyAgreement;
use App\Models\HostAgencyWallet;
use Illuminate\Database\Seeder;

class HostAgencyDefaultSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Default Global Commission for Agency Hosts (60% Host / 10% Agency / 30% Platform)
        CommissionConfig::firstOrCreate(
            ['scope' => 'global_agency', 'is_default' => true],
            [
                'name'                  => 'Default Agency Host Commission (60 / 10 / 30)',
                'host_type'             => 'agency',
                'host_percentage'       => 60.00,
                'agency_percentage'     => 10.00,
                'platform_percentage'   => 30.00,
                'coin_to_currency_rate' => 0.1000,
                'currency'              => 'BDT',
                'effective_from'        => now(),
                'status'                => 'active',
            ]
        );

        // 2. Default Global Commission for Independent (Direct) Hosts (70% Host / 0% Agency / 30% Platform)
        CommissionConfig::firstOrCreate(
            ['scope' => 'global_independent', 'is_default' => true],
            [
                'name'                  => 'Default Independent Host Commission (70 / 0 / 30)',
                'host_type'             => 'independent',
                'host_percentage'       => 70.00,
                'agency_percentage'     => 0.00,
                'platform_percentage'   => 30.00,
                'coin_to_currency_rate' => 0.1000,
                'currency'              => 'BDT',
                'effective_from'        => now(),
                'status'                => 'active',
            ]
        );

        // 3. Platform Revenue Wallet
        HostAgencyWallet::firstOrCreate(
            ['owner_type' => 'platform', 'owner_id' => 0, 'currency' => 'BDT'],
            [
                'total_earnings'    => 0,
                'available_balance' => 0,
                'pending_balance'   => 0,
                'locked_balance'    => 0,
            ]
        );

        // 4. Default Digital Agreements
        HostAgencyAgreement::firstOrCreate(
            ['agreement_type' => 'agency_host', 'version' => '1.0'],
            [
                'title'              => 'Chinchins Live Agency Host Agreement v1.0',
                'content'            => "1. Agency Affiliation: As an Agency Host, you operate under your assigned Agency on Chinchins Live.\n2. Commission & Earnings: Eligible gift earnings are split according to the active Commission Configuration at the time of each transaction. Historical earnings are immutable.\n3. Attendance & Conduct: Hosts must maintain valid backend-verified live sessions. Artificial inflation, multi-device duplicate streaming, or fraudulent gifting is strictly prohibited.\n4. Transfers: Switching agencies or becoming an Independent Host requires formal approval from Admin.",
                'commission_summary' => 'Default: 60% Host / 10% Agency / 30% Platform (Admin configurable)',
                'min_live_hours'     => 60.00,
                'monthly_target'     => 100000,
                'is_active'          => true,
                'effective_from'     => now(),
            ]
        );

        HostAgencyAgreement::firstOrCreate(
            ['agreement_type' => 'independent_host', 'version' => '1.0'],
            [
                'title'              => 'Chinchins Live Independent (Direct) Host Agreement v1.0',
                'content'            => "1. Direct Platform Relationship: As an Independent Host, you work directly under Chinchins Live without any Agency affiliation.\n2. Commission & Earnings: No Agency commission is deducted from your earnings. Eligible gift earnings are split directly between Host and Platform according to the active Independent Commission Configuration.\n3. Withdrawals: You may submit withdrawal requests directly from your available Host Wallet balance.\n4. Compliance & Anti-Fraud: All live hours and gift earnings are verified server-side. Fraudulent activity may lead to suspension.",
                'commission_summary' => 'Default: 70% Host / 0% Agency / 30% Platform (Admin configurable)',
                'min_live_hours'     => 60.00,
                'monthly_target'     => 100000,
                'is_active'          => true,
                'effective_from'     => now(),
            ]
        );

        HostAgencyAgreement::firstOrCreate(
            ['agreement_type' => 'agency', 'version' => '1.0'],
            [
                'title'              => 'Chinchins Live Official Agency Partner Agreement v1.0',
                'content'            => "1. Agency Operations: Agency Owners may recruit and manage Agency Hosts subject to Admin approval.\n2. Data Isolation: Agencies may only view performance and financial data for their own assigned active hosts.\n3. Agency Commission: Commissions are automatically credited to the Agency Wallet only for eligible transactions of assigned Agency Hosts. Independent Hosts generate zero Agency Commission.\n4. Compliance: Agencies must not engage in fake gifting, unauthorized transfers, or policy violations.",
                'commission_summary' => 'Default: 10% Agency Commission on assigned Agency Hosts',
                'min_live_hours'     => 0.00,
                'monthly_target'     => 500000,
                'is_active'          => true,
                'effective_from'     => now(),
            ]
        );
    }
}
