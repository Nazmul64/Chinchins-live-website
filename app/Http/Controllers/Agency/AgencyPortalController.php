<?php

namespace App\Http\Controllers\Agency;

use App\Http\Controllers\Controller;
use App\Models\Agency;
use App\Models\AgencyEarning;
use App\Models\Host;
use App\Models\HostAgencyWithdrawal;
use App\Models\HostApplication;
use App\Models\User;
use App\Services\HostAgency\WalletLedgerService;
use App\Services\HostAgency\WithdrawalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AgencyPortalController extends Controller
{
    public function __construct(
        protected WalletLedgerService $walletLedger,
        protected WithdrawalService $withdrawalService
    ) {}

    /**
     * Resolve the authenticated user's owned Agency (strict data isolation).
     */
    protected function resolveAgency(): ?Agency
    {
        $user = Auth::user();
        if (!$user) {
            return null;
        }

        return Agency::where('owner_user_id', $user->id)
            ->whereIn('status', ['active', 'suspended'])
            ->latest('id')
            ->first();
    }

    public function dashboard()
    {
        $agency = $this->resolveAgency();
        if (!$agency) {
            return view('agency.no_agency');
        }

        $wallet = $this->walletLedger->getOrCreateWallet('agency', $agency->id, 'BDT');
        $thirtyDaysAgo = now()->subDays(30);

        $stats = [
            'total_hosts'            => Host::where('agency_id', $agency->id)->count(),
            'active_hosts'           => Host::where('agency_id', $agency->id)->where('status', 'active')->count(),
            'pending_applications'   => HostApplication::where('agency_id', $agency->id)->whereIn('status', ['pending', 'under_review'])->count(),
            'last_30d_commission'    => (float) AgencyEarning::where('agency_id', $agency->id)->where('created_at', '>=', $thirtyDaysAgo)->sum('commission_amount'),
            'last_30d_gross_coins'   => (int) AgencyEarning::where('agency_id', $agency->id)->where('created_at', '>=', $thirtyDaysAgo)->sum('gross_coins'),
            'total_commission'       => (float) $wallet->total_earnings,
            'available_balance'      => (float) $wallet->available_balance,
            'locked_balance'         => (float) $wallet->locked_balance,
            'total_live_hours'       => round((Host::where('agency_id', $agency->id)->sum('total_live_seconds') + Host::where('agency_id', $agency->id)->sum('total_party_seconds')) / 3600, 2),
        ];

        $topHosts = Host::with('user')
            ->where('agency_id', $agency->id)
            ->withSum('earnings as total_earned', 'host_amount')
            ->orderByDesc('total_earned')
            ->limit(10)
            ->get();

        return view('agency.dashboard', compact('agency', 'wallet', 'stats', 'topHosts'));
    }

    public function hosts(Request $request)
    {
        $agency = $this->resolveAgency();
        if (!$agency) {
            return view('agency.no_agency');
        }

        $query = Host::with('user')
            ->where('agency_id', $agency->id)
            ->withSum('earnings as monthly_earned', 'host_amount');

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('host_code', 'like', "%{$s}%")
                  ->orWhereHas('user', fn($u) => $u->where('name', 'like', "%{$s}%")->orWhere('display_name', 'like', "%{$s}%")->orWhere('account_id', 'like', "%{$s}%"));
            });
        }

        $hosts = $query->latest()->paginate(20)->withQueryString();
        $applications = HostApplication::with('user')
            ->where('agency_id', $agency->id)
            ->latest()
            ->limit(20)
            ->get();

        return view('agency.hosts', compact('agency', 'hosts', 'applications'));
    }

    /**
     * Agency Owner submits a Host Recruitment Application (requires Admin approval).
     */
    public function recruitHost(Request $request)
    {
        $agency = $this->resolveAgency();
        if (!$agency || $agency->status !== 'active') {
            return redirect()->back()->with('error', 'Only active agencies can recruit new hosts.');
        }

        $validated = $request->validate([
            'user_identifier'  => 'required|string|max:100',
            'full_name'        => 'required|string|max:150',
            'phone'            => 'nullable|string|max:40',
            'application_note' => 'nullable|string|max:500',
        ]);

        $targetUser = User::where('account_id', $validated['user_identifier'])
            ->orWhere('id', is_numeric($validated['user_identifier']) ? (int) $validated['user_identifier'] : 0)
            ->orWhere('email', $validated['user_identifier'])
            ->first();

        if (!$targetUser) {
            return redirect()->back()->with('error', 'No Chinchins Live user found with that Account ID / User ID / Email.');
        }

        if (Host::where('user_id', $targetUser->id)->exists()) {
            return redirect()->back()->with('error', 'This user is already a registered Host.');
        }

        HostApplication::create([
            'user_id'              => $targetUser->id,
            'host_type'            => 'agency',
            'agency_id'            => $agency->id,
            'submitted_by_user_id' => Auth::id(),
            'recruitment_source'   => 'agency',
            'full_name'            => $validated['full_name'],
            'email'                => $targetUser->email,
            'phone'                => $validated['phone'] ?? $targetUser->phone,
            'country'              => $targetUser->country ?? $agency->country,
            'application_note'     => $validated['application_note'] ?? null,
            'status'               => 'pending',
            'agency_approved_by'   => Auth::id(),
            'agency_approved_at'   => now(),
        ]);

        return redirect()->back()->with('success', 'Host recruitment application submitted! Pending Super Admin approval.');
    }

    public function earnings()
    {
        $agency = $this->resolveAgency();
        if (!$agency) {
            return view('agency.no_agency');
        }

        $wallet = $this->walletLedger->getOrCreateWallet('agency', $agency->id, 'BDT');
        $earnings = AgencyEarning::with(['host.user', 'hostEarning'])
            ->where('agency_id', $agency->id)
            ->latest()
            ->paginate(20);

        return view('agency.earnings', compact('agency', 'wallet', 'earnings'));
    }

    public function withdrawals()
    {
        $agency = $this->resolveAgency();
        if (!$agency) {
            return view('agency.no_agency');
        }

        $wallet = $this->walletLedger->getOrCreateWallet('agency', $agency->id, 'BDT');
        $withdrawals = HostAgencyWithdrawal::where('owner_type', 'agency')
            ->where('owner_id', $agency->id)
            ->latest()
            ->paginate(20);

        return view('agency.withdrawals', compact('agency', 'wallet', 'withdrawals'));
    }

    public function requestWithdrawal(Request $request)
    {
        $agency = $this->resolveAgency();
        if (!$agency) {
            return redirect()->back()->with('error', 'Agency account not found.');
        }

        $validated = $request->validate([
            'amount'              => 'required|numeric|min:100',
            'payment_method'      => 'required|string|max:50',
            'account_number'      => 'required|string|max:100',
            'account_holder_name' => 'required|string|max:150',
            'request_note'        => 'nullable|string|max:500',
        ]);

        try {
            $this->withdrawalService->createRequest(
                'agency',
                $agency->id,
                (int) Auth::id(),
                (float) $validated['amount'],
                $validated['payment_method'],
                $validated['account_number'],
                $validated['account_holder_name'],
                $validated['request_note'] ?? null
            );
            return redirect()->back()->with('success', 'Agency withdrawal request submitted! Balance locked pending payout.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
