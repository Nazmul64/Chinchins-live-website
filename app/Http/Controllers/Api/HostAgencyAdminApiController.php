<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Agency;
use App\Models\AgencyEarning;
use App\Models\CommissionConfig;
use App\Models\Host;
use App\Models\HostAgencyWithdrawal;
use App\Models\HostEarning;
use App\Services\HostAgency\HostLifecycleService;
use App\Services\HostAgency\WithdrawalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HostAgencyAdminApiController extends Controller
{
    public function __construct(
        protected HostLifecycleService $hostLifecycle,
        protected WithdrawalService $withdrawalService
    ) {}

    protected function ensureAdmin(Request $request): ?JsonResponse
    {
        $user = $request->user();
        if (!$user || (!method_exists($user, 'isSuperAdmin') || !$user->isSuperAdmin())) {
            return response()->json(['status' => false, 'message' => 'Forbidden. Super Admin access required.'], 403);
        }
        return null;
    }

    public function hosts(Request $request): JsonResponse
    {
        if ($err = $this->ensureAdmin($request)) return $err;
        $query = Host::with(['user:id,account_id,name,display_name,avatar', 'agency:id,agency_code,name']);
        if ($request->filled('host_type')) $query->where('host_type', $request->host_type);
        if ($request->filled('status')) $query->where('status', $request->status);
        return response()->json(['status' => true, 'data' => $query->latest()->paginate(25)]);
    }

    public function storeHost(Request $request): JsonResponse
    {
        if ($err = $this->ensureAdmin($request)) return $err;
        $validated = $request->validate([
            'user_id'              => 'required|exists:users,id',
            'host_type'            => 'required|in:agency,independent',
            'agency_id'            => 'nullable|required_if:host_type,agency|exists:agencies,id',
            'commission_config_id' => 'nullable|exists:commission_configs,id',
        ]);
        $host = $this->hostLifecycle->createOrActivateHost($validated, (int) $request->user()->id);
        return response()->json(['status' => true, 'data' => $host], 201);
    }

    public function approveHost(Request $request, int $id): JsonResponse
    {
        if ($err = $this->ensureAdmin($request)) return $err;
        $host = Host::findOrFail($id);
        $host->update(['status' => 'active', 'approved_by' => $request->user()->id, 'approved_at' => now()]);
        return response()->json(['status' => true, 'data' => $host]);
    }

    public function suspendHost(Request $request, int $id): JsonResponse
    {
        if ($err = $this->ensureAdmin($request)) return $err;
        $host = Host::findOrFail($id);
        $host->update(['status' => 'suspended', 'suspension_reason' => $request->input('reason', 'Suspended via Admin API')]);
        return response()->json(['status' => true, 'data' => $host]);
    }

    public function agencies(Request $request): JsonResponse
    {
        if ($err = $this->ensureAdmin($request)) return $err;
        return response()->json(['status' => true, 'data' => Agency::with('owner:id,name,display_name')->withCount('hosts')->latest()->paginate(25)]);
    }

    public function hostEarnings(Request $request): JsonResponse
    {
        if ($err = $this->ensureAdmin($request)) return $err;
        return response()->json(['status' => true, 'data' => HostEarning::with(['host.user:id,name,display_name', 'agency:id,name'])->latest()->paginate(25)]);
    }

    public function agencyEarnings(Request $request): JsonResponse
    {
        if ($err = $this->ensureAdmin($request)) return $err;
        return response()->json(['status' => true, 'data' => AgencyEarning::with(['agency:id,name', 'host.user:id,name,display_name'])->latest()->paginate(25)]);
    }

    public function withdrawals(Request $request): JsonResponse
    {
        if ($err = $this->ensureAdmin($request)) return $err;
        return response()->json(['status' => true, 'data' => HostAgencyWithdrawal::with('user:id,name,display_name')->latest()->paginate(25)]);
    }

    public function approveWithdrawal(Request $request, int $id): JsonResponse
    {
        if ($err = $this->ensureAdmin($request)) return $err;
        $wd = HostAgencyWithdrawal::findOrFail($id);
        $updated = $this->withdrawalService->approveAndPay($wd, (int) $request->user()->id, $request->input('transaction_reference'), $request->input('admin_note'));
        return response()->json(['status' => true, 'data' => $updated]);
    }

    public function rejectWithdrawal(Request $request, int $id): JsonResponse
    {
        if ($err = $this->ensureAdmin($request)) return $err;
        $wd = HostAgencyWithdrawal::findOrFail($id);
        $updated = $this->withdrawalService->rejectOrCancel($wd, (int) $request->user()->id, $request->input('reason', 'Rejected by Admin'));
        return response()->json(['status' => true, 'data' => $updated]);
    }

    public function reports(Request $request): JsonResponse
    {
        if ($err = $this->ensureAdmin($request)) return $err;
        return response()->json([
            'status' => true,
            'data'   => [
                'total_hosts'            => Host::count(),
                'agency_hosts'           => Host::where('host_type', 'agency')->count(),
                'independent_hosts'      => Host::where('host_type', 'independent')->count(),
                'total_agencies'         => Agency::count(),
                'total_gift_coins'       => (int) HostEarning::sum('gross_coins'),
                'total_host_earnings'    => (float) HostEarning::sum('host_amount'),
                'total_agency_earnings'  => (float) AgencyEarning::sum('commission_amount'),
                'total_platform_revenue' => (float) HostEarning::sum('platform_amount'),
                'pending_withdrawals'    => (float) HostAgencyWithdrawal::where('status', 'pending')->sum('amount'),
            ],
        ]);
    }

    public function storeCommissionSetting(Request $request): JsonResponse
    {
        if ($err = $this->ensureAdmin($request)) return $err;
        $validated = $request->validate([
            'name'                  => 'required|string|max:150',
            'scope'                 => 'required|in:global_agency,global_independent,agency,host,campaign,country',
            'host_type'             => 'required|in:agency,independent,both',
            'host_percentage'       => 'required|numeric|min:0|max:100',
            'agency_percentage'     => 'required|numeric|min:0|max:100',
            'platform_percentage'   => 'required|numeric|min:0|max:100',
            'coin_to_currency_rate' => 'required|numeric|min:0.0001',
            'currency'              => 'required|string|max:10',
        ]);
        if ($validated['host_type'] === 'independent') {
            $validated['agency_percentage'] = 0.00;
            $validated['platform_percentage'] = round(max(0, 100 - $validated['host_percentage']), 2);
        }
        $config = CommissionConfig::create(array_merge($validated, ['status' => 'active', 'effective_from' => now(), 'created_by' => $request->user()->id]));
        return response()->json(['status' => true, 'data' => $config], 201);
    }
}
