<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Agency;
use App\Models\AgencyApplication;
use App\Models\AgencyEarning;
use App\Models\CommissionConfig;
use App\Models\Host;
use App\Models\HostAgencyAgreement;
use App\Models\HostAgencyAuditLog;
use App\Models\HostAgencyHistory;
use App\Models\HostAgencyWallet;
use App\Models\HostAgencyWithdrawal;
use App\Models\HostApplication;
use App\Models\HostBonus;
use App\Models\HostDailyStatistic;
use App\Models\HostEarning;
use App\Models\HostLiveSession;
use App\Models\User;
use App\Services\HostAgency\CommissionEngineService;
use App\Services\HostAgency\HostLifecycleService;
use App\Services\HostAgency\WalletLedgerService;
use App\Services\HostAgency\WithdrawalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HostAgencyAdminController extends Controller
{
    public function __construct(
        protected HostLifecycleService $hostLifecycle,
        protected CommissionEngineService $commissionEngine,
        protected WithdrawalService $withdrawalService,
        protected WalletLedgerService $walletLedger
    ) {}

    /**
     * Host & Agency Executive Dashboard.
     */
    public function dashboard()
    {
        $stats = [
            'total_hosts'           => Host::count(),
            'active_hosts'          => Host::where('status', 'active')->count(),
            'agency_hosts'          => Host::where('host_type', 'agency')->count(),
            'independent_hosts'     => Host::where('host_type', 'independent')->count(),
            'total_agencies'        => Agency::count(),
            'active_agencies'       => Agency::where('status', 'active')->count(),
            'pending_host_apps'     => HostApplication::whereIn('status', ['pending', 'under_review'])->count(),
            'pending_agency_apps'   => AgencyApplication::whereIn('status', ['pending', 'under_review'])->count(),
            'pending_transfers'     => HostAgencyHistory::whereIn('transfer_status', ['pending', 'agency_accepted'])->count(),
            'pending_withdrawals'   => HostAgencyWithdrawal::whereIn('status', ['pending', 'under_review', 'approved', 'processing'])->count(),
            'total_host_earnings'   => (float) HostEarning::where('status', 'credited')->sum('host_amount'),
            'total_agency_earnings' => (float) AgencyEarning::where('status', 'credited')->sum('commission_amount'),
            'total_platform_rev'    => (float) HostEarning::where('status', 'credited')->sum('platform_amount'),
            'total_gift_coins'      => (int) HostEarning::where('status', 'credited')->sum('gross_coins'),
            'total_bonuses_paid'    => (float) HostBonus::where('status', 'paid')->sum('bonus_amount'),
            'fraud_alerts_count'    => HostAgencyAuditLog::where('category', 'fraud')->where('created_at', '>=', now()->subDays(7))->count(),
        ];

        $recentEarnings = HostEarning::with(['host.user', 'agency'])
            ->latest()
            ->limit(10)
            ->get();

        $topHosts = Host::with(['user', 'agency'])
            ->withSum('earnings as total_earned', 'host_amount')
            ->orderByDesc('total_earned')
            ->limit(8)
            ->get();

        $topAgencies = Agency::with('owner')
            ->withCount('hosts')
            ->withSum('earnings as total_commission', 'commission_amount')
            ->orderByDesc('total_commission')
            ->limit(6)
            ->get();

        return view('admin.host_agency.dashboard', compact('stats', 'recentEarnings', 'topHosts', 'topAgencies'));
    }

    /**
     * Dual Host Management: All Hosts / Agency Hosts / Independent Hosts.
     */
    public function hosts(Request $request)
    {
        $type = $request->get('type', 'all'); // all | agency | independent
        $query = Host::with(['user', 'agency', 'commissionConfig']);

        if ($type === 'agency') {
            $query->where('host_type', 'agency');
        } elseif ($type === 'independent') {
            $query->where('host_type', 'independent');
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('agency_id')) {
            $query->where('agency_id', $request->agency_id);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('host_code', 'like', "%{$s}%")
                  ->orWhereHas('user', function ($uq) use ($s) {
                      $uq->where('name', 'like', "%{$s}%")
                         ->orWhere('display_name', 'like', "%{$s}%")
                         ->orWhere('email', 'like', "%{$s}%")
                         ->orWhere('phone', 'like', "%{$s}%")
                         ->orWhere('account_id', 'like', "%{$s}%");
                  });
            });
        }

        $hosts = $query->latest()->paginate(20)->withQueryString();
        $agencies = Agency::where('status', 'active')->orderBy('name')->get();
        $commissionConfigs = CommissionConfig::where('status', 'active')->orderBy('name')->get();
        $eligibleUsers = User::whereDoesntHave('hostProfile')
            ->orderByDesc('id')
            ->limit(200)
            ->get(['id', 'account_id', 'name', 'display_name', 'email', 'phone']);

        $counts = [
            'all'         => Host::count(),
            'agency'      => Host::where('host_type', 'agency')->count(),
            'independent' => Host::where('host_type', 'independent')->count(),
            'active'      => Host::where('status', 'active')->count(),
        ];

        return view('admin.host_agency.hosts', compact('hosts', 'type', 'agencies', 'commissionConfigs', 'eligibleUsers', 'counts'));
    }

    /**
     * Create a new Agency Host or Independent Host directly from Admin Panel.
     */
    public function storeHost(Request $request)
    {
        $validated = $request->validate([
            'user_id'                => 'required|exists:users,id',
            'host_type'              => 'required|in:agency,independent',
            'agency_id'              => 'nullable|required_if:host_type,agency|exists:agencies,id',
            'commission_config_id'   => 'nullable|exists:commission_configs,id',
            'custom_host_percentage' => 'nullable|numeric|min:0|max:100',
            'daily_min_hours'        => 'nullable|numeric|min:0|max:24',
            'monthly_target_hours'   => 'nullable|numeric|min:0|max:744',
            'monthly_target_coins'   => 'nullable|integer|min:0',
        ]);

        try {
            $host = $this->hostLifecycle->createOrActivateHost($validated, (int) Auth::id());
            ActivityLog::record('host_agency', 'host_created', "Admin created {$host->host_type} host {$host->host_code}", ['host_id' => $host->id]);
            return redirect()->back()->with('success', "Host {$host->host_code} ({$host->host_type}) created and activated successfully!");
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Update Host settings / commission / status.
     */
    public function updateHost(Request $request, int $id)
    {
        $host = Host::findOrFail($id);

        $validated = $request->validate([
            'host_type'              => 'required|in:agency,independent',
            'agency_id'              => 'nullable|required_if:host_type,agency|exists:agencies,id',
            'commission_config_id'   => 'nullable|exists:commission_configs,id',
            'custom_host_percentage' => 'nullable|numeric|min:0|max:100',
            'daily_min_hours'        => 'nullable|numeric|min:0|max:24',
            'monthly_target_hours'   => 'nullable|numeric|min:0|max:744',
            'monthly_target_coins'   => 'nullable|integer|min:0',
            'status'                 => 'required|in:pending,active,suspended,deactivated',
            'suspension_reason'      => 'nullable|string|max:500',
        ]);

        $agencyId = $validated['host_type'] === 'agency' ? $validated['agency_id'] : null;

        $old = ['host_type' => $host->host_type, 'agency_id' => $host->agency_id, 'status' => $host->status];

        $host->update([
            'host_type'              => $validated['host_type'],
            'agency_id'              => $agencyId,
            'commission_config_id'   => $validated['commission_config_id'] ?? null,
            'custom_host_percentage' => $validated['custom_host_percentage'] ?? null,
            'daily_min_hours'        => $validated['daily_min_hours'] ?? $host->daily_min_hours,
            'monthly_target_hours'   => $validated['monthly_target_hours'] ?? $host->monthly_target_hours,
            'monthly_target_coins'   => $validated['monthly_target_coins'] ?? $host->monthly_target_coins,
            'status'                 => $validated['status'],
            'suspension_reason'      => $validated['status'] === 'suspended' ? ($validated['suspension_reason'] ?? 'Suspended by Admin') : null,
        ]);

        if ($old['host_type'] !== $host->host_type || $old['agency_id'] !== $host->agency_id) {
            HostAgencyHistory::create([
                'host_id'              => $host->id,
                'previous_host_type'   => $old['host_type'],
                'new_host_type'        => $host->host_type,
                'previous_agency_id'   => $old['agency_id'],
                'new_agency_id'        => $host->agency_id,
                'requested_by_user_id' => Auth::id(),
                'request_type'         => $host->host_type === 'independent' ? 'leave_to_independent' : 'agency_transfer',
                'transfer_status'      => 'approved',
                'approved_by'          => Auth::id(),
                'approved_at'          => now(),
                'effective_at'         => now(),
                'reason'               => 'Updated directly by Admin',
            ]);
        }

        HostAgencyAuditLog::log('approval', 'host_updated', "Admin updated Host {$host->host_code}", 'host', $host->id, $old, $host->only(['host_type', 'agency_id', 'status']));

        return redirect()->back()->with('success', "Host {$host->host_code} updated successfully.");
    }

    /**
     * Quick toggle Suspend / Activate Host.
     */
    public function toggleHostStatus(Request $request, int $id)
    {
        $host = Host::findOrFail($id);
        $newStatus = $host->status === 'active' ? 'suspended' : 'active';
        $host->update([
            'status'            => $newStatus,
            'suspension_reason' => $newStatus === 'suspended' ? ($request->input('reason') ?: 'Suspended by Admin') : null,
        ]);

        HostAgencyAuditLog::log('security', 'host_status_toggled', "Host {$host->host_code} status changed to {$newStatus}", 'host', $host->id);

        return redirect()->back()->with('success', "Host {$host->host_code} is now {$newStatus}.");
    }

    /**
     * Host Applications Queue.
     */
    public function hostApplications(Request $request)
    {
        $query = HostApplication::with(['user', 'agency', 'submittedBy', 'reviewer']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('host_type')) {
            $query->where('host_type', $request->host_type);
        }

        $applications = $query->latest()->paginate(20)->withQueryString();
        $agencies = Agency::where('status', 'active')->orderBy('name')->get();
        $commissionConfigs = CommissionConfig::where('status', 'active')->get();

        return view('admin.host_agency.host_applications', compact('applications', 'agencies', 'commissionConfigs'));
    }

    public function approveHostApplication(Request $request, int $id)
    {
        $application = HostApplication::findOrFail($id);

        try {
            $host = $this->hostLifecycle->approveApplication($application, (int) Auth::id(), [
                'host_type'            => $request->input('host_type', $application->host_type),
                'agency_id'            => $request->input('agency_id', $application->agency_id),
                'commission_config_id' => $request->input('commission_config_id'),
            ]);
            return redirect()->back()->with('success', "Application approved! Host {$host->host_code} is now active.");
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function rejectHostApplication(Request $request, int $id)
    {
        $application = HostApplication::findOrFail($id);
        $application->update([
            'status'           => 'rejected',
            'reviewed_by'      => Auth::id(),
            'reviewed_at'      => now(),
            'rejection_reason' => $request->input('rejection_reason', 'Rejected by Admin'),
        ]);

        HostAgencyAuditLog::log('approval', 'host_application_rejected', "Host application #{$application->id} rejected", 'host_application', $application->id);

        return redirect()->back()->with('success', 'Host application rejected.');
    }

    /**
     * Agency Management List & Create.
     */
    public function agencies(Request $request)
    {
        $query = Agency::with(['owner', 'commissionConfig'])
            ->withCount(['hosts', 'activeHosts'])
            ->withSum('earnings as total_commission', 'commission_amount');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('agency_code', 'like', "%{$s}%")
                  ->orWhere('invite_code', 'like', "%{$s}%")
                  ->orWhere('email', 'like', "%{$s}%")
                  ->orWhere('phone', 'like', "%{$s}%");
            });
        }

        $agencies = $query->latest()->paginate(18)->withQueryString();
        $commissionConfigs = CommissionConfig::where('status', 'active')
            ->whereIn('host_type', ['agency', 'both'])
            ->orderBy('name')
            ->get();
        $users = User::orderByDesc('id')->limit(200)->get(['id', 'account_id', 'name', 'display_name', 'email', 'phone']);

        return view('admin.host_agency.agencies', compact('agencies', 'commissionConfigs', 'users'));
    }

    public function storeAgency(Request $request)
    {
        $validated = $request->validate([
            'name'                     => 'required|string|max:150',
            'owner_user_id'            => 'nullable|exists:users,id',
            'owner_name'               => 'nullable|required_without:owner_user_id|string|max:120',
            'email'                    => 'nullable|required_without:owner_user_id|email|max:150',
            'phone'                    => 'nullable|string|max:40',
            'password'                 => 'nullable|required_without:owner_user_id|string|min:6',
            'country'                  => 'nullable|string|max:80',
            'address'                  => 'nullable|string|max:500',
            'description'              => 'nullable|string|max:1000',
            'commission_config_id'     => 'nullable|exists:commission_configs,id',
            'custom_agency_percentage' => 'nullable|numeric|min:0|max:50',
            'min_host_requirement'     => 'nullable|integer|min:0',
            'monthly_target_coins'     => 'nullable|integer|min:0',
            'tier_level'               => 'nullable|string|max:10',
            'can_act_as_reseller'      => 'nullable|boolean',
        ]);

        $agency = DB::transaction(function () use ($validated, $request) {
            $ownerUserId = $validated['owner_user_id'] ?? null;

            if ($ownerUserId) {
                $existingOwner = User::find($ownerUserId);
                if ($existingOwner && !empty($validated['password'])) {
                    $existingOwner->update(['password' => \Illuminate\Support\Facades\Hash::make($validated['password'])]);
                }
            } else {
                $email = strtolower(trim((string) $validated['email']));
                $existingUser = User::where('email', $email)->first();
                if ($existingUser) {
                    $ownerUserId = $existingUser->id;
                    if (!empty($validated['password'])) {
                        $existingUser->update(['password' => \Illuminate\Support\Facades\Hash::make($validated['password'])]);
                    }
                } else {
                    $newOwner = User::create([
                        'name'         => trim((string) $validated['owner_name']),
                        'display_name' => trim((string) $validated['owner_name']),
                        'email'        => $email,
                        'phone'        => $validated['phone'] ?? null,
                        'country'      => $validated['country'] ?? 'Bangladesh',
                        'password'     => \Illuminate\Support\Facades\Hash::make($validated['password']),
                        'account_id'   => (string) random_int(10000000, 99999999),
                    ]);
                    $ownerUserId = $newOwner->id;
                }
            }

            $agency = Agency::create([
                'agency_code'              => Agency::generateUniqueCode($validated['country'] ?? 'BD'),
                'invite_code'              => Agency::generateInviteCode(),
                'name'                     => $validated['name'],
                'owner_user_id'            => $ownerUserId,
                'email'                    => $validated['email'] ?? null,
                'phone'                    => $validated['phone'] ?? null,
                'country'                  => $validated['country'] ?? 'Bangladesh',
                'address'                  => $validated['address'] ?? null,
                'description'              => $validated['description'] ?? null,
                'status'                   => 'active',
                'commission_config_id'     => $validated['commission_config_id'] ?? null,
                'custom_agency_percentage' => $validated['custom_agency_percentage'] ?? null,
                'min_host_requirement'     => $validated['min_host_requirement'] ?? 0,
                'monthly_target_coins'     => $validated['monthly_target_coins'] ?? 0,
                'tier_level'               => $validated['tier_level'] ?? 'D',
                'can_act_as_reseller'      => $request->boolean('can_act_as_reseller'),
                'approved_by'              => Auth::id(),
                'approved_at'              => now(),
            ]);

            $this->walletLedger->getOrCreateWallet('agency', $agency->id, 'BDT');

            HostAgencyAuditLog::log('approval', 'agency_created', "Admin created Agency {$agency->name} ({$agency->agency_code})", 'agency', $agency->id);

            return $agency;
        });

        return redirect()->back()->with('success', "Agency {$agency->name} ({$agency->agency_code}) created! They can now log in at " . route('agency.login'));
    }

    public function updateAgency(Request $request, int $id)
    {
        $agency = Agency::with('owner')->findOrFail($id);

        $validated = $request->validate([
            'name'                     => 'required|string|max:150',
            'email'                    => 'nullable|email|max:150',
            'phone'                    => 'nullable|string|max:40',
            'country'                  => 'nullable|string|max:80',
            'status'                   => 'required|in:pending,active,suspended,rejected,terminated',
            'new_password'             => 'nullable|string|min:6',
            'commission_config_id'     => 'nullable|exists:commission_configs,id',
            'custom_agency_percentage' => 'nullable|numeric|min:0|max:50',
            'min_host_requirement'     => 'nullable|integer|min:0',
            'monthly_target_coins'     => 'nullable|integer|min:0',
            'tier_level'               => 'nullable|string|max:10',
            'can_act_as_reseller'      => 'nullable|boolean',
        ]);

        if (!empty($validated['new_password']) && $agency->owner) {
            $agency->owner->update(['password' => \Illuminate\Support\Facades\Hash::make($validated['new_password'])]);
        }

        $agency->update(array_merge($validated, [
            'can_act_as_reseller' => $request->boolean('can_act_as_reseller'),
        ]));

        HostAgencyAuditLog::log('approval', 'agency_updated', "Admin updated Agency {$agency->agency_code}", 'agency', $agency->id);

        return redirect()->back()->with('success', "Agency {$agency->name} updated.");
    }

    /**
     * Agency Applications Queue.
     */
    public function agencyApplications(Request $request)
    {
        $query = AgencyApplication::with(['user', 'reviewer']);
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        $applications = $query->latest()->paginate(20)->withQueryString();

        return view('admin.host_agency.agency_applications', compact('applications'));
    }

    public function approveAgencyApplication(int $id)
    {
        $application = AgencyApplication::findOrFail($id);

        DB::transaction(function () use ($application) {
            $agency = Agency::create([
                'agency_code'   => Agency::generateUniqueCode($application->country ?? 'BD'),
                'invite_code'   => Agency::generateInviteCode(),
                'name'          => $application->agency_name,
                'owner_user_id' => $application->user_id,
                'email'         => $application->email,
                'phone'         => $application->phone,
                'country'       => $application->country,
                'address'       => $application->address,
                'description'   => $application->description,
                'status'        => 'active',
                'approved_by'   => Auth::id(),
                'approved_at'   => now(),
            ]);

            $this->walletLedger->getOrCreateWallet('agency', $agency->id, 'BDT');

            $application->update([
                'status'      => 'approved',
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);

            HostAgencyAuditLog::log('approval', 'agency_application_approved', "Approved Agency Application #{$application->id} -> {$agency->agency_code}", 'agency', $agency->id);
        });

        return redirect()->back()->with('success', 'Agency application approved and Agency account created!');
    }

    public function rejectAgencyApplication(Request $request, int $id)
    {
        $application = AgencyApplication::findOrFail($id);
        $application->update([
            'status'           => 'rejected',
            'reviewed_by'      => Auth::id(),
            'reviewed_at'      => now(),
            'rejection_reason' => $request->input('rejection_reason', 'Rejected by Admin'),
        ]);

        return redirect()->back()->with('success', 'Agency application rejected.');
    }

    /**
     * Host Transfers & Independent <-> Agency Conversions.
     */
    public function transfers(Request $request)
    {
        $query = HostAgencyHistory::with(['host.user', 'previousAgency', 'newAgency', 'requestedBy', 'approver']);
        if ($request->filled('status')) {
            $query->where('transfer_status', $request->status);
        }
        $transfers = $query->latest()->paginate(20)->withQueryString();
        $hosts = Host::with('user')->where('status', 'active')->orderByDesc('id')->get();
        $agencies = Agency::where('status', 'active')->orderBy('name')->get();

        return view('admin.host_agency.transfers', compact('transfers', 'hosts', 'agencies'));
    }

    public function storeTransfer(Request $request)
    {
        $validated = $request->validate([
            'host_id'       => 'required|exists:hosts,id',
            'new_host_type' => 'required|in:agency,independent',
            'new_agency_id' => 'nullable|required_if:new_host_type,agency|exists:agencies,id',
            'reason'        => 'nullable|string|max:500',
        ]);

        $host = Host::findOrFail($validated['host_id']);
        $newType = $validated['new_host_type'];
        $newAgencyId = $newType === 'agency' ? $validated['new_agency_id'] : null;

        $requestType = 'agency_transfer';
        if ($host->host_type === 'independent' && $newType === 'agency') {
            $requestType = 'join_agency';
        } elseif ($host->host_type === 'agency' && $newType === 'independent') {
            $requestType = 'leave_to_independent';
        }

        $transfer = HostAgencyHistory::create([
            'host_id'              => $host->id,
            'previous_host_type'   => $host->host_type,
            'new_host_type'        => $newType,
            'previous_agency_id'   => $host->agency_id,
            'new_agency_id'        => $newAgencyId,
            'requested_by_user_id' => Auth::id(),
            'request_type'         => $requestType,
            'transfer_status'      => 'pending',
            'reason'               => $validated['reason'] ?? 'Initiated by Admin',
        ]);

        $this->hostLifecycle->approveTransfer($transfer, (int) Auth::id());

        return redirect()->back()->with('success', "Host {$host->host_code} transferred successfully! Historical earnings remain preserved.");
    }

    public function approveTransfer(int $id)
    {
        $transfer = HostAgencyHistory::findOrFail($id);
        try {
            $this->hostLifecycle->approveTransfer($transfer, (int) Auth::id());
            return redirect()->back()->with('success', 'Host transfer approved and applied!');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function rejectTransfer(Request $request, int $id)
    {
        $transfer = HostAgencyHistory::findOrFail($id);
        $transfer->update([
            'transfer_status'  => 'rejected',
            'approved_by'      => Auth::id(),
            'approved_at'      => now(),
            'rejection_reason' => $request->input('rejection_reason', 'Rejected by Admin'),
        ]);

        return redirect()->back()->with('success', 'Transfer request rejected.');
    }

    /**
     * Host & Agency Earnings Ledger.
     */
    public function earnings(Request $request)
    {
        $tab = $request->get('tab', 'host'); // host | agency

        $hostQuery = HostEarning::with(['host.user', 'agency']);
        if ($request->filled('host_type')) {
            $hostQuery->where('host_type_snapshot', $request->host_type);
        }
        if ($request->filled('agency_id')) {
            $hostQuery->where('agency_id_snapshot', $request->agency_id);
        }

        $hostEarnings = $hostQuery->latest()->paginate(20)->withQueryString();
        $agencyEarnings = AgencyEarning::with(['agency', 'host.user', 'hostEarning'])->latest()->paginate(20)->withQueryString();
        $agencies = Agency::orderBy('name')->get();

        $summary = [
            'gross_coins'      => (int) HostEarning::sum('gross_coins'),
            'distributable'    => (float) HostEarning::sum('distributable_amount'),
            'host_total'       => (float) HostEarning::sum('host_amount'),
            'agency_total'     => (float) HostEarning::sum('agency_amount'),
            'platform_total'   => (float) HostEarning::sum('platform_amount'),
            'independent_earn' => (float) HostEarning::where('host_type_snapshot', 'independent')->sum('host_amount'),
        ];

        return view('admin.host_agency.earnings', compact('tab', 'hostEarnings', 'agencyEarnings', 'agencies', 'summary'));
    }

    /**
     * Commission Configuration Management.
     */
    public function commissions()
    {
        $configs = CommissionConfig::latest()->get();
        return view('admin.host_agency.commissions', compact('configs'));
    }

    public function storeCommission(Request $request)
    {
        $validated = $request->validate([
            'name'                  => 'required|string|max:150',
            'scope'                 => 'required|in:global_agency,global_independent,agency,host,campaign,country',
            'host_type'             => 'required|in:agency,independent,both',
            'host_percentage'       => 'required|numeric|min:0|max:100',
            'agency_percentage'     => 'required|numeric|min:0|max:100',
            'platform_percentage'   => 'required|numeric|min:0|max:100',
            'coin_to_currency_rate' => 'required|numeric|min:0.0001|max:1000',
            'currency'              => 'required|string|max:10',
            'is_default'            => 'nullable|boolean',
        ]);

        // Enforce 0% agency for independent configs
        if ($validated['host_type'] === 'independent' || $validated['scope'] === 'global_independent') {
            $validated['agency_percentage'] = 0.00;
            $validated['platform_percentage'] = round(max(0, 100 - $validated['host_percentage']), 2);
        }

        $totalPct = round($validated['host_percentage'] + $validated['agency_percentage'] + $validated['platform_percentage'], 2);
        if (abs($totalPct - 100.00) > 0.05) {
            return redirect()->back()->with('error', "Host + Agency + Platform percentages must sum to 100% (currently {$totalPct}%).");
        }

        if ($request->boolean('is_default')) {
            CommissionConfig::where('scope', $validated['scope'])->update(['is_default' => false]);
        }

        $config = CommissionConfig::create(array_merge($validated, [
            'is_default'     => $request->boolean('is_default'),
            'effective_from' => now(),
            'status'         => 'active',
            'created_by'     => Auth::id(),
        ]));

        HostAgencyAuditLog::log('commission', 'commission_config_created', "Created commission rule: {$config->name}", 'commission_config', $config->id, null, $validated);

        return redirect()->back()->with('success', "Commission rule '{$config->name}' saved. Historical transactions remain unchanged.");
    }

    public function toggleCommission(int $id)
    {
        $config = CommissionConfig::findOrFail($id);
        $config->update(['status' => $config->status === 'active' ? 'inactive' : 'active']);
        return redirect()->back()->with('success', 'Commission configuration status updated.');
    }

    /**
     * Host Salary, Bonuses & Incentives.
     */
    public function bonuses()
    {
        $bonuses = HostBonus::with(['host.user', 'agency', 'approver'])->latest()->paginate(20);
        $hosts = Host::with('user')->where('status', 'active')->orderByDesc('id')->get();
        return view('admin.host_agency.bonuses', compact('bonuses', 'hosts'));
    }

    public function storeBonus(Request $request)
    {
        $validated = $request->validate([
            'host_id'        => 'required|exists:hosts,id',
            'bonus_type'     => 'required|in:monthly_target,weekly_target,live_hour,gift_collection,new_host_joining,performance,campaign,invitation',
            'title'          => 'required|string|max:150',
            'period_key'     => 'nullable|string|max:20',
            'target_value'   => 'nullable|numeric|min:0',
            'achieved_value' => 'nullable|numeric|min:0',
            'bonus_amount'   => 'required|numeric|min:1',
            'notes'          => 'nullable|string|max:500',
            'credit_now'     => 'nullable|boolean',
        ]);

        $host = Host::findOrFail($validated['host_id']);

        $bonus = HostBonus::create([
            'host_id'        => $host->id,
            'agency_id'      => $host->agency_id,
            'bonus_type'     => $validated['bonus_type'],
            'title'          => $validated['title'],
            'period_key'     => $validated['period_key'] ?? now()->format('Y-m'),
            'target_value'   => $validated['target_value'] ?? 0,
            'achieved_value' => $validated['achieved_value'] ?? 0,
            'bonus_amount'   => $validated['bonus_amount'],
            'currency'       => 'BDT',
            'status'         => 'pending',
            'notes'          => $validated['notes'] ?? null,
        ]);

        if ($request->boolean('credit_now')) {
            $this->hostLifecycle->approveAndCreditBonus($bonus, (int) Auth::id());
            return redirect()->back()->with('success', "Bonus credited directly to Host {$host->host_code}'s wallet!");
        }

        return redirect()->back()->with('success', 'Host bonus created (Pending Approval).');
    }

    public function approveBonus(int $id)
    {
        $bonus = HostBonus::findOrFail($id);
        $this->hostLifecycle->approveAndCreditBonus($bonus, (int) Auth::id());
        return redirect()->back()->with('success', 'Bonus approved and credited to Host wallet!');
    }

    public function rejectBonus(int $id)
    {
        $bonus = HostBonus::findOrFail($id);
        $bonus->update(['status' => 'rejected', 'approved_by' => Auth::id(), 'approved_at' => now()]);
        return redirect()->back()->with('success', 'Bonus rejected.');
    }

    /**
     * Host & Agency Withdrawal Requests.
     */
    public function withdrawals(Request $request)
    {
        $ownerType = $request->get('owner_type', 'all'); // all | host | agency
        $query = HostAgencyWithdrawal::with(['user', 'wallet', 'reviewer']);

        if (in_array($ownerType, ['host', 'agency'], true)) {
            $query->where('owner_type', $ownerType);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $withdrawals = $query->latest()->paginate(20)->withQueryString();
        $counts = [
            'pending_host'   => HostAgencyWithdrawal::where('owner_type', 'host')->where('status', 'pending')->count(),
            'pending_agency' => HostAgencyWithdrawal::where('owner_type', 'agency')->where('status', 'pending')->count(),
            'total_paid'     => (float) HostAgencyWithdrawal::where('status', 'paid')->sum('amount'),
        ];

        return view('admin.host_agency.withdrawals', compact('withdrawals', 'ownerType', 'counts'));
    }

    public function approveWithdrawal(Request $request, int $id)
    {
        $withdrawal = HostAgencyWithdrawal::findOrFail($id);
        try {
            $this->withdrawalService->approveAndPay(
                $withdrawal,
                (int) Auth::id(),
                $request->input('transaction_reference'),
                $request->input('admin_note'),
                $request->input('target_status', 'paid')
            );
            return redirect()->back()->with('success', "Withdrawal {$withdrawal->withdrawal_reference} processed successfully!");
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function rejectWithdrawal(Request $request, int $id)
    {
        $withdrawal = HostAgencyWithdrawal::findOrFail($id);
        try {
            $this->withdrawalService->rejectOrCancel(
                $withdrawal,
                (int) Auth::id(),
                $request->input('admin_note', 'Rejected by Admin'),
                'rejected'
            );
            return redirect()->back()->with('success', "Withdrawal {$withdrawal->withdrawal_reference} rejected and balance refunded to wallet.");
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Host Attendance & Live Performance.
     */
    public function attendance(Request $request)
    {
        $sessions = HostLiveSession::with(['host.user', 'host.agency'])
            ->latest('started_at')
            ->paginate(20);

        $dailyStats = HostDailyStatistic::with(['host.user', 'host.agency'])
            ->latest('stat_date')
            ->limit(30)
            ->get();

        return view('admin.host_agency.attendance', compact('sessions', 'dailyStats'));
    }

    /**
     * Digital Agreements Management.
     */
    public function agreements()
    {
        $agreements = HostAgencyAgreement::withCount('acceptances')->latest()->get();
        return view('admin.host_agency.agreements', compact('agreements'));
    }

    public function storeAgreement(Request $request)
    {
        $validated = $request->validate([
            'agreement_type'     => 'required|in:agency_host,independent_host,agency',
            'title'              => 'required|string|max:180',
            'version'            => 'required|string|max:20',
            'content'            => 'required|string',
            'commission_summary' => 'nullable|string|max:500',
            'min_live_hours'     => 'nullable|numeric|min:0',
            'monthly_target'     => 'nullable|integer|min:0',
        ]);

        HostAgencyAgreement::create(array_merge($validated, [
            'is_active'      => true,
            'effective_from' => now(),
        ]));

        return redirect()->back()->with('success', 'Digital agreement published successfully!');
    }

    /**
     * Fraud Detection & Financial Audit Logs.
     */
    public function auditLogs(Request $request)
    {
        $query = HostAgencyAuditLog::with('actor');
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }
        if ($request->filled('severity')) {
            $query->where('severity', $request->severity);
        }
        $logs = $query->latest()->paginate(25)->withQueryString();
        return view('admin.host_agency.audit_logs', compact('logs'));
    }

    /**
     * Export CSV Reports (Host Earnings / Agency Earnings / Hosts Summary).
     */
    public function exportReport(Request $request): StreamedResponse
    {
        $type = $request->get('type', 'host_earnings');
        $filename = "chinchins_{$type}_" . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($type) {
            $out = fopen('php://output', 'w');

            if ($type === 'agency_earnings') {
                fputcsv($out, ['ID', 'Agency', 'Agency Code', 'Host Code', 'Gross Coins', 'Commission %', 'Commission Amount', 'Currency', 'Status', 'Created At']);
                AgencyEarning::with(['agency', 'host'])->latest()->chunk(200, function ($rows) use ($out) {
                    foreach ($rows as $row) {
                        fputcsv($out, [
                            $row->id,
                            $row->agency?->name,
                            $row->agency?->agency_code,
                            $row->host?->host_code,
                            $row->gross_coins,
                            $row->commission_percentage,
                            $row->commission_amount,
                            $row->currency,
                            $row->status,
                            $row->created_at?->toDateTimeString(),
                        ]);
                    }
                });
            } else {
                fputcsv($out, ['Reference', 'Host Code', 'Host Type', 'Agency', 'Gross Coins', 'Distributable', 'Host %', 'Host Amount', 'Agency %', 'Agency Amount', 'Platform %', 'Platform Amount', 'Currency', 'Created At']);
                HostEarning::with(['host', 'agency'])->latest()->chunk(200, function ($rows) use ($out) {
                    foreach ($rows as $row) {
                        fputcsv($out, [
                            $row->earning_reference,
                            $row->host?->host_code,
                            $row->host_type_snapshot,
                            $row->agency?->name ?? 'Direct (Independent)',
                            $row->gross_coins,
                            $row->distributable_amount,
                            $row->host_percentage_snapshot,
                            $row->host_amount,
                            $row->agency_percentage_snapshot,
                            $row->agency_amount,
                            $row->platform_percentage_snapshot,
                            $row->platform_amount,
                            $row->currency,
                            $row->created_at?->toDateTimeString(),
                        ]);
                    }
                });
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
