<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Agency;
use App\Models\Host;
use App\Models\HostAgencyAgreement;
use App\Models\HostAgencyAgreementAcceptance;
use App\Models\HostAgencyHistory;
use App\Models\HostAgencyWalletTransaction;
use App\Models\HostAgencyWithdrawal;
use App\Models\HostApplication;
use App\Models\HostBonus;
use App\Models\HostDailyStatistic;
use App\Models\HostEarning;
use App\Services\HostAgency\CommissionEngineService;
use App\Services\HostAgency\WalletLedgerService;
use App\Services\HostAgency\WithdrawalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HostApiController extends Controller
{
    public function __construct(
        protected CommissionEngineService $commissionEngine,
        protected WalletLedgerService $walletLedger,
        protected WithdrawalService $withdrawalService
    ) {}

    protected function resolveHost(Request $request): ?Host
    {
        $user = $request->user();
        if (!$user) {
            return null;
        }
        return Host::with('agency')->where('user_id', $user->id)->first();
    }

    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user();
        $host = $this->resolveHost($request);

        if (!$host) {
            $pendingApp = HostApplication::where('user_id', $user->id)->latest()->first();
            return response()->json([
                'status'           => true,
                'is_host'          => false,
                'application'      => $pendingApp,
                'message'          => 'User is not yet an approved Host.',
            ]);
        }

        $wallet = $this->walletLedger->getOrCreateWallet('host', $host->id, 'BDT');
        $split = $this->commissionEngine->resolveEffectiveCommission($host);

        $todayStart = now()->startOfDay();
        $monthStart = now()->startOfMonth();

        $todayEarnings = (float) HostEarning::where('host_id', $host->id)->where('created_at', '>=', $todayStart)->sum('host_amount');
        $monthEarnings = (float) HostEarning::where('host_id', $host->id)->where('created_at', '>=', $monthStart)->sum('host_amount');
        $monthLiveSec = (int) HostDailyStatistic::where('host_id', $host->id)->where('stat_date', '>=', $monthStart->toDateString())->sum('valid_live_seconds');
        $monthLiveHours = round($monthLiveSec / 3600, 2);

        return response()->json([
            'status'  => true,
            'is_host' => true,
            'data'    => [
                'host_id'              => $host->id,
                'host_code'            => $host->host_code,
                'host_type'            => $host->host_type,
                'account_type_label'   => $host->is_independent ? 'Independent Host' : 'Agency Host',
                'show_my_agency'       => !$host->is_independent,
                'host_status'          => $host->status,
                'host_level'           => $host->host_level,
                'agency'               => $host->is_independent ? null : [
                    'id'          => $host->agency?->id,
                    'name'        => $host->agency?->name,
                    'agency_code' => $host->agency?->agency_code,
                    'logo_url'    => $host->agency?->logo_url,
                    'status'      => $host->agency?->status,
                ],
                'earnings'             => [
                    'today'             => $todayEarnings,
                    'this_month'        => $monthEarnings,
                    'total_earnings'    => (float) $wallet->total_earnings,
                    'available_balance' => (float) $wallet->available_balance,
                    'pending_balance'   => (float) $wallet->pending_balance,
                    'locked_balance'    => (float) $wallet->locked_balance,
                    'total_withdrawals' => (float) $wallet->total_withdrawals,
                    'total_bonuses'     => (float) $wallet->total_bonuses,
                    'currency'          => $wallet->currency,
                ],
                'live_stats'           => [
                    'total_live_hours'     => $host->total_live_hours,
                    'monthly_live_hours'   => $monthLiveHours,
                    'monthly_target_hours' => (float) $host->monthly_target_hours,
                    'target_progress_pct'  => $host->monthly_target_hours > 0 ? min(100, round(($monthLiveHours / $host->monthly_target_hours) * 100, 1)) : 0,
                    'total_received_gifts' => (int) $host->total_received_gifts_coins,
                    'total_live_sessions'  => (int) $host->total_live_sessions,
                ],
                'commission'           => $split,
            ],
        ]);
    }

    public function profile(Request $request): JsonResponse
    {
        $host = $this->resolveHost($request);
        if (!$host) {
            return response()->json(['status' => false, 'message' => 'Host profile not found.'], 404);
        }

        return response()->json([
            'status' => true,
            'data'   => $host->load(['user:id,account_id,name,display_name,avatar,country', 'agency:id,agency_code,name,logo,status']),
        ]);
    }

    public function apply(Request $request): JsonResponse
    {
        $user = $request->user();

        if (Host::where('user_id', $user->id)->where('status', 'active')->exists()) {
            return response()->json(['status' => false, 'message' => 'You are already an active Host.'], 409);
        }

        $validated = $request->validate([
            'host_type'        => 'required|in:agency,independent',
            'agency_id'        => 'nullable|exists:agencies,id',
            'invite_code'      => 'nullable|string|max:32',
            'full_name'        => 'required|string|max:150',
            'phone'            => 'nullable|string|max:40',
            'email'            => 'nullable|email|max:150',
            'country'          => 'nullable|string|max:80',
            'gender'           => 'nullable|string|max:20',
            'date_of_birth'    => 'nullable|date',
            'social_links'     => 'nullable|array',
            'application_note' => 'nullable|string|max:1000',
        ]);

        $agencyId = null;
        if ($validated['host_type'] === 'agency') {
            if (!empty($validated['invite_code'])) {
                $agency = Agency::where('invite_code', $validated['invite_code'])
                    ->orWhere('agency_code', $validated['invite_code'])
                    ->where('status', 'active')
                    ->first();
                if (!$agency) {
                    return response()->json(['status' => false, 'message' => 'Invalid or inactive Agency invite code.'], 422);
                }
                $agencyId = $agency->id;
            } elseif (!empty($validated['agency_id'])) {
                $agencyId = (int) $validated['agency_id'];
            } else {
                return response()->json(['status' => false, 'message' => 'Please select an Agency or enter an Agency Invite Code.'], 422);
            }
        }

        $application = HostApplication::create([
            'user_id'              => $user->id,
            'host_type'            => $validated['host_type'],
            'agency_id'            => $agencyId,
            'submitted_by_user_id' => $user->id,
            'recruitment_source'   => 'self',
            'full_name'            => $validated['full_name'],
            'email'                => $validated['email'] ?? $user->email,
            'phone'                => $validated['phone'] ?? $user->phone,
            'country'              => $validated['country'] ?? $user->country,
            'gender'               => $validated['gender'] ?? $user->gender,
            'date_of_birth'        => $validated['date_of_birth'] ?? null,
            'social_links'         => $validated['social_links'] ?? null,
            'application_note'     => $validated['application_note'] ?? null,
            'status'               => 'pending',
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Host application submitted successfully. Pending Admin review.',
            'data'    => $application,
        ], 201);
    }

    public function agency(Request $request): JsonResponse
    {
        $host = $this->resolveHost($request);
        if (!$host) {
            return response()->json(['status' => false, 'message' => 'Host profile not found.'], 404);
        }

        if ($host->is_independent || !$host->agency) {
            return response()->json([
                'status'         => true,
                'host_type'      => 'independent',
                'show_my_agency' => false,
                'agency'         => null,
                'message'        => 'Independent Host — directly managed by Chinchins Live.',
            ]);
        }

        $split = $this->commissionEngine->resolveEffectiveCommission($host);

        return response()->json([
            'status'         => true,
            'host_type'      => 'agency',
            'show_my_agency' => true,
            'agency'         => [
                'id'              => $host->agency->id,
                'name'            => $host->agency->name,
                'agency_code'     => $host->agency->agency_code,
                'logo_url'        => $host->agency->logo_url,
                'owner_name'      => $host->agency->owner?->display_name ?? $host->agency->owner?->name,
                'contact_phone'   => $host->agency->phone,
                'contact_email'   => $host->agency->email,
                'status'          => $host->agency->status,
                'joined_at'       => $host->joined_at,
                'commission_rate' => $split['host_percentage'],
            ],
        ]);
    }

    public function earnings(Request $request): JsonResponse
    {
        $host = $this->resolveHost($request);
        if (!$host) {
            return response()->json(['status' => false, 'message' => 'Host profile not found.'], 404);
        }

        $earnings = HostEarning::where('host_id', $host->id)
            ->latest()
            ->paginate(20);

        return response()->json(['status' => true, 'data' => $earnings]);
    }

    public function transactions(Request $request): JsonResponse
    {
        $host = $this->resolveHost($request);
        if (!$host) {
            return response()->json(['status' => false, 'message' => 'Host profile not found.'], 404);
        }

        $wallet = $this->walletLedger->getOrCreateWallet('host', $host->id, 'BDT');
        $txns = HostAgencyWalletTransaction::where('wallet_id', $wallet->id)
            ->latest()
            ->paginate(25);

        return response()->json(['status' => true, 'wallet' => $wallet, 'data' => $txns]);
    }

    public function liveStatistics(Request $request): JsonResponse
    {
        $host = $this->resolveHost($request);
        if (!$host) {
            return response()->json(['status' => false, 'message' => 'Host profile not found.'], 404);
        }

        $days = (int) $request->get('days', 30);
        $since = now()->subDays(max(1, min(90, $days)))->toDateString();

        $daily = HostDailyStatistic::where('host_id', $host->id)
            ->where('stat_date', '>=', $since)
            ->orderByDesc('stat_date')
            ->get();

        return response()->json([
            'status' => true,
            'data'   => [
                'total_duration_seconds' => (int) ($host->total_live_seconds + $host->total_party_seconds),
                'live_duration_seconds'  => (int) $host->total_live_seconds,
                'party_duration_seconds' => (int) $host->total_party_seconds,
                'period_live_seconds'    => (int) $daily->sum('live_seconds'),
                'period_party_seconds'   => (int) $daily->sum('party_seconds'),
                'period_gifts_coins'     => (int) $daily->sum('gifts_received_coins'),
                'period_earnings'        => (float) $daily->sum('host_earnings'),
                'attendance_days_met'    => (int) $daily->where('attendance_met', true)->count(),
                'daily_breakdown'        => $daily,
            ],
        ]);
    }

    public function monthlyTarget(Request $request): JsonResponse
    {
        $host = $this->resolveHost($request);
        if (!$host) {
            return response()->json(['status' => false, 'message' => 'Host profile not found.'], 404);
        }

        $monthStart = now()->startOfMonth()->toDateString();
        $stats = HostDailyStatistic::where('host_id', $host->id)
            ->where('stat_date', '>=', $monthStart)
            ->get();

        $achievedHours = round($stats->sum('valid_live_seconds') / 3600, 2);
        $achievedCoins = (int) $stats->sum('gifts_received_coins');

        return response()->json([
            'status' => true,
            'data'   => [
                'month'                 => now()->format('Y-m'),
                'daily_min_hours'       => (float) $host->daily_min_hours,
                'monthly_target_hours'  => (float) $host->monthly_target_hours,
                'achieved_hours'        => $achievedHours,
                'hours_progress_pct'    => $host->monthly_target_hours > 0 ? min(100, round(($achievedHours / $host->monthly_target_hours) * 100, 1)) : 0,
                'monthly_target_coins'  => (int) $host->monthly_target_coins,
                'achieved_coins'        => $achievedCoins,
                'valid_attendance_days' => (int) $stats->where('attendance_met', true)->count(),
            ],
        ]);
    }

    public function bonuses(Request $request): JsonResponse
    {
        $host = $this->resolveHost($request);
        if (!$host) {
            return response()->json(['status' => false, 'message' => 'Host profile not found.'], 404);
        }

        $bonuses = HostBonus::where('host_id', $host->id)->latest()->paginate(20);
        return response()->json(['status' => true, 'data' => $bonuses]);
    }

    public function withdrawals(Request $request): JsonResponse
    {
        $host = $this->resolveHost($request);
        if (!$host) {
            return response()->json(['status' => false, 'message' => 'Host profile not found.'], 404);
        }

        $withdrawals = HostAgencyWithdrawal::where('owner_type', 'host')
            ->where('owner_id', $host->id)
            ->latest()
            ->paginate(20);

        return response()->json(['status' => true, 'data' => $withdrawals]);
    }

    public function storeWithdrawal(Request $request): JsonResponse
    {
        $host = $this->resolveHost($request);
        if (!$host || $host->status !== 'active') {
            return response()->json(['status' => false, 'message' => 'Only active Hosts can submit withdrawal requests.'], 403);
        }

        $validated = $request->validate([
            'amount'              => 'required|numeric|min:50',
            'payment_method'      => 'required|string|max:50',
            'account_number'      => 'required|string|max:100',
            'account_holder_name' => 'required|string|max:150',
            'request_note'        => 'nullable|string|max:500',
        ]);

        try {
            $withdrawal = $this->withdrawalService->createRequest(
                'host',
                $host->id,
                (int) $request->user()->id,
                (float) $validated['amount'],
                $validated['payment_method'],
                $validated['account_number'],
                $validated['account_holder_name'],
                $validated['request_note'] ?? null
            );

            return response()->json([
                'status'  => true,
                'message' => 'Withdrawal request submitted successfully.',
                'data'    => $withdrawal,
            ], 201);
        } catch (\Throwable $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function transferRequest(Request $request): JsonResponse
    {
        $host = $this->resolveHost($request);
        if (!$host) {
            return response()->json(['status' => false, 'message' => 'Host profile not found.'], 404);
        }

        $validated = $request->validate([
            'new_host_type' => 'required|in:agency,independent',
            'new_agency_id' => 'nullable|required_if:new_host_type,agency|exists:agencies,id',
            'reason'        => 'nullable|string|max:500',
        ]);

        $newType = $validated['new_host_type'];
        $newAgencyId = $newType === 'agency' ? (int) $validated['new_agency_id'] : null;

        $requestType = 'agency_transfer';
        if ($host->host_type === 'independent' && $newType === 'agency') {
            $requestType = 'join_agency';
        } elseif ($host->host_type === 'agency' && $newType === 'independent') {
            $requestType = 'leave_to_independent';
        }

        $history = HostAgencyHistory::create([
            'host_id'              => $host->id,
            'previous_host_type'   => $host->host_type,
            'new_host_type'        => $newType,
            'previous_agency_id'   => $host->agency_id,
            'new_agency_id'        => $newAgencyId,
            'requested_by_user_id' => $request->user()->id,
            'request_type'         => $requestType,
            'transfer_status'      => 'pending',
            'reason'               => $validated['reason'] ?? null,
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Transfer request submitted and pending approval.',
            'data'    => $history,
        ], 201);
    }

    public function agreement(Request $request): JsonResponse
    {
        $host = $this->resolveHost($request);
        $type = ($host && $host->host_type === 'agency') ? 'agency_host' : 'independent_host';
        $agreement = HostAgencyAgreement::where('agreement_type', $type)->where('is_active', true)->latest()->first();

        $accepted = false;
        if ($host && $agreement) {
            $accepted = HostAgencyAgreementAcceptance::where('agreement_id', $agreement->id)
                ->where('owner_type', 'host')
                ->where('owner_id', $host->id)
                ->exists();
        }

        return response()->json([
            'status'    => true,
            'accepted'  => $accepted,
            'agreement' => $agreement,
        ]);
    }

    public function acceptAgreement(Request $request): JsonResponse
    {
        $host = $this->resolveHost($request);
        if (!$host) {
            return response()->json(['status' => false, 'message' => 'Host profile not found.'], 404);
        }

        $validated = $request->validate(['agreement_id' => 'required|exists:host_agency_agreements,id']);
        $agreement = HostAgencyAgreement::findOrFail($validated['agreement_id']);

        $acceptance = HostAgencyAgreementAcceptance::firstOrCreate(
            [
                'agreement_id' => $agreement->id,
                'owner_type'   => 'host',
                'owner_id'     => $host->id,
            ],
            [
                'user_id'     => $request->user()->id,
                'version'     => $agreement->version,
                'accepted_at' => now(),
                'ip_address'  => $request->ip(),
                'user_agent'  => substr((string) $request->userAgent(), 0, 250),
            ]
        );

        return response()->json(['status' => true, 'message' => 'Agreement accepted.', 'data' => $acceptance]);
    }
}
