<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Agency;
use App\Models\AgencyApplication;
use App\Models\AgencyEarning;
use App\Models\Host;
use App\Models\HostAgencyWalletTransaction;
use App\Models\HostAgencyWithdrawal;
use App\Models\HostApplication;
use App\Models\HostEarning;
use App\Models\User;
use App\Services\HostAgency\WalletLedgerService;
use App\Services\HostAgency\WithdrawalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AgencyApiController extends Controller
{
    public function __construct(
        protected WalletLedgerService $walletLedger,
        protected WithdrawalService $withdrawalService
    ) {}

    /**
     * Strict Agency Data Isolation: resolves ONLY the authenticated user's own Agency.
     */
    protected function resolveAgency(Request $request): ?Agency
    {
        $user = $request->user();
        if (!$user) {
            return null;
        }
        return Agency::where('owner_user_id', $user->id)->latest('id')->first();
    }

    public function dashboard(Request $request): JsonResponse
    {
        $agency = $this->resolveAgency($request);
        if (!$agency) {
            $pendingApp = AgencyApplication::where('user_id', $request->user()->id)->latest()->first();
            return response()->json([
                'status'      => true,
                'is_agency'   => false,
                'application' => $pendingApp,
                'message'     => 'No Agency owned by this account.',
            ]);
        }

        $wallet = $this->walletLedger->getOrCreateWallet('agency', $agency->id, 'BDT');
        $since30d = now()->subDays(30);
        $since7d = now()->subDays(7);

        $hostIds = Host::where('agency_id', $agency->id)->pluck('id');
        $earningHostCount = HostEarning::whereIn('host_id', $hostIds)->where('created_at', '>=', $since30d)->distinct('host_id')->count('host_id');
        $activeHosts7d = Host::where('agency_id', $agency->id)->where('status', 'active')->where('updated_at', '>=', $since7d)->count();

        return response()->json([
            'status'    => true,
            'is_agency' => true,
            'data'      => [
                'agency_id'             => $agency->id,
                'agency_code'           => $agency->agency_code,
                'invite_code'           => $agency->invite_code,
                'name'                  => $agency->name,
                'logo_url'              => $agency->logo_url,
                'tier_level'            => $agency->tier_level,
                'status'                => $agency->status,
                'total_hosts'           => $hostIds->count(),
                'active_hosts'          => Host::where('agency_id', $agency->id)->where('status', 'active')->count(),
                'pending_applications'  => HostApplication::where('agency_id', $agency->id)->whereIn('status', ['pending', 'under_review'])->count(),
                'earning_hosts_30d'     => $earningHostCount,
                'active_hosts_7d'       => $activeHosts7d,
                'last_30d_host_coins'   => (int) AgencyEarning::where('agency_id', $agency->id)->where('created_at', '>=', $since30d)->sum('gross_coins'),
                'last_30d_commission'   => (float) AgencyEarning::where('agency_id', $agency->id)->where('created_at', '>=', $since30d)->sum('commission_amount'),
                'wallet'                => [
                    'available_balance' => (float) $wallet->available_balance,
                    'pending_balance'   => (float) $wallet->pending_balance,
                    'locked_balance'    => (float) $wallet->locked_balance,
                    'total_earnings'    => (float) $wallet->total_earnings,
                    'total_withdrawals' => (float) $wallet->total_withdrawals,
                    'currency'          => $wallet->currency,
                ],
            ],
        ]);
    }

    public function profile(Request $request): JsonResponse
    {
        $agency = $this->resolveAgency($request);
        if (!$agency) {
            return response()->json(['status' => false, 'message' => 'Agency not found.'], 404);
        }
        return response()->json(['status' => true, 'data' => $agency]);
    }

    public function apply(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'agency_name' => 'required|string|max:150',
            'email'       => 'nullable|email|max:150',
            'phone'       => 'required|string|max:40',
            'country'     => 'nullable|string|max:80',
            'address'     => 'nullable|string|max:500',
            'description' => 'nullable|string|max:1000',
        ]);

        $app = AgencyApplication::create(array_merge($validated, [
            'user_id' => $request->user()->id,
            'status'  => 'pending',
        ]));

        return response()->json([
            'status'  => true,
            'message' => 'Agency application submitted. Pending Admin review.',
            'data'    => $app,
        ], 201);
    }

    public function hosts(Request $request): JsonResponse
    {
        $agency = $this->resolveAgency($request);
        if (!$agency) {
            return response()->json(['status' => false, 'message' => 'Agency not found.'], 404);
        }

        $hosts = Host::with('user:id,account_id,name,display_name,avatar,is_online')
            ->where('agency_id', $agency->id)
            ->withSum('earnings as total_earned', 'host_amount')
            ->latest()
            ->paginate(20);

        return response()->json(['status' => true, 'data' => $hosts]);
    }

    public function showHost(Request $request, int $id): JsonResponse
    {
        $agency = $this->resolveAgency($request);
        if (!$agency) {
            return response()->json(['status' => false, 'message' => 'Agency not found.'], 404);
        }

        // Strict isolation: only return if host belongs to THIS agency
        $host = Host::with('user:id,account_id,name,display_name,avatar,is_online')
            ->where('agency_id', $agency->id)
            ->where('id', $id)
            ->first();

        if (!$host) {
            return response()->json(['status' => false, 'message' => 'Host not found in your agency.'], 404);
        }

        $since30d = now()->subDays(30);
        return response()->json([
            'status' => true,
            'data'   => [
                'host'                   => $host,
                'live_duration_seconds'  => (int) $host->total_live_seconds,
                'party_duration_seconds' => (int) $host->total_party_seconds,
                'last_30d_earnings'      => (float) HostEarning::where('host_id', $host->id)->where('created_at', '>=', $since30d)->sum('host_amount'),
                'last_30d_coins'         => (int) HostEarning::where('host_id', $host->id)->where('created_at', '>=', $since30d)->sum('gross_coins'),
            ],
        ]);
    }

    public function recruitHost(Request $request): JsonResponse
    {
        $agency = $this->resolveAgency($request);
        if (!$agency || $agency->status !== 'active') {
            return response()->json(['status' => false, 'message' => 'Only active Agencies can recruit hosts.'], 403);
        }

        $validated = $request->validate([
            'user_id'          => 'required',
            'full_name'        => 'required|string|max:150',
            'phone'            => 'nullable|string|max:40',
            'application_note' => 'nullable|string|max:500',
        ]);

        $targetUser = User::where('id', $validated['user_id'])->orWhere('account_id', $validated['user_id'])->first();
        if (!$targetUser) {
            return response()->json(['status' => false, 'message' => 'Target Chinchins user not found.'], 404);
        }

        $app = HostApplication::create([
            'user_id'              => $targetUser->id,
            'host_type'            => 'agency',
            'agency_id'            => $agency->id,
            'submitted_by_user_id' => $request->user()->id,
            'recruitment_source'   => 'agency',
            'full_name'            => $validated['full_name'],
            'email'                => $targetUser->email,
            'phone'                => $validated['phone'] ?? $targetUser->phone,
            'application_note'     => $validated['application_note'] ?? null,
            'status'               => 'pending',
            'agency_approved_by'   => $request->user()->id,
            'agency_approved_at'   => now(),
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Host recruitment submitted for Super Admin approval.',
            'data'    => $app,
        ], 201);
    }

    public function earnings(Request $request): JsonResponse
    {
        $agency = $this->resolveAgency($request);
        if (!$agency) {
            return response()->json(['status' => false, 'message' => 'Agency not found.'], 404);
        }

        $earnings = AgencyEarning::with(['host.user:id,name,display_name,avatar'])
            ->where('agency_id', $agency->id)
            ->latest()
            ->paginate(20);

        return response()->json(['status' => true, 'data' => $earnings]);
    }

    public function transactions(Request $request): JsonResponse
    {
        $agency = $this->resolveAgency($request);
        if (!$agency) {
            return response()->json(['status' => false, 'message' => 'Agency not found.'], 404);
        }

        $wallet = $this->walletLedger->getOrCreateWallet('agency', $agency->id, 'BDT');
        $txns = HostAgencyWalletTransaction::where('wallet_id', $wallet->id)->latest()->paginate(25);

        return response()->json(['status' => true, 'wallet' => $wallet, 'data' => $txns]);
    }

    public function performance(Request $request): JsonResponse
    {
        $agency = $this->resolveAgency($request);
        if (!$agency) {
            return response()->json(['status' => false, 'message' => 'Agency not found.'], 404);
        }

        $rankedHosts = Host::with('user:id,account_id,name,display_name,avatar')
            ->where('agency_id', $agency->id)
            ->withSum('earnings as total_earned', 'host_amount')
            ->orderByDesc('total_earned')
            ->limit(20)
            ->get();

        return response()->json([
            'status' => true,
            'data'   => [
                'daily_commission'   => (float) AgencyEarning::where('agency_id', $agency->id)->where('created_at', '>=', now()->startOfDay())->sum('commission_amount'),
                'weekly_commission'  => (float) AgencyEarning::where('agency_id', $agency->id)->where('created_at', '>=', now()->startOfWeek())->sum('commission_amount'),
                'monthly_commission' => (float) AgencyEarning::where('agency_id', $agency->id)->where('created_at', '>=', now()->startOfMonth())->sum('commission_amount'),
                'host_ranking'       => $rankedHosts,
            ],
        ]);
    }

    public function hostApplications(Request $request): JsonResponse
    {
        $agency = $this->resolveAgency($request);
        if (!$agency) {
            return response()->json(['status' => false, 'message' => 'Agency not found.'], 404);
        }

        $apps = HostApplication::with('user:id,account_id,name,display_name,avatar')
            ->where('agency_id', $agency->id)
            ->latest()
            ->paginate(20);

        return response()->json(['status' => true, 'data' => $apps]);
    }

    public function withdrawals(Request $request): JsonResponse
    {
        $agency = $this->resolveAgency($request);
        if (!$agency) {
            return response()->json(['status' => false, 'message' => 'Agency not found.'], 404);
        }

        $list = HostAgencyWithdrawal::where('owner_type', 'agency')
            ->where('owner_id', $agency->id)
            ->latest()
            ->paginate(20);

        return response()->json(['status' => true, 'data' => $list]);
    }

    public function storeWithdrawal(Request $request): JsonResponse
    {
        $agency = $this->resolveAgency($request);
        if (!$agency || $agency->status !== 'active') {
            return response()->json(['status' => false, 'message' => 'Only active Agencies can request payouts.'], 403);
        }

        $validated = $request->validate([
            'amount'              => 'required|numeric|min:100',
            'payment_method'      => 'required|string|max:50',
            'account_number'      => 'required|string|max:100',
            'account_holder_name' => 'required|string|max:150',
            'request_note'        => 'nullable|string|max:500',
        ]);

        try {
            $withdrawal = $this->withdrawalService->createRequest(
                'agency',
                $agency->id,
                (int) $request->user()->id,
                (float) $validated['amount'],
                $validated['payment_method'],
                $validated['account_number'],
                $validated['account_holder_name'],
                $validated['request_note'] ?? null
            );

            return response()->json(['status' => true, 'message' => 'Agency withdrawal submitted.', 'data' => $withdrawal], 201);
        } catch (\Throwable $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }
}
