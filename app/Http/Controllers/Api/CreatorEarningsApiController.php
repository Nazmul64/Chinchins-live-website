<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CreatorEarningsLedger;
use App\Models\CreatorWithdrawal;
use App\Models\MonetizationSetting;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Services\CreatorEarningsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CreatorEarningsApiController extends Controller
{
    public function __construct(
        protected CreatorEarningsService $earningsService
    ) {}

    protected function resolveUser(Request $request): ?User
    {
        if ($u = $request->user('sanctum') ?? $request->user()) return $u;
        if (Auth::guard('sanctum')->check()) return Auth::guard('sanctum')->user();

        $token = $request->bearerToken() ?: $request->header('Authorization');
        if ($token && class_exists('\Laravel\Sanctum\PersonalAccessToken')) {
            $clean = trim(str_replace(['Bearer', 'bearer'], '', $token));
            $pat = \Laravel\Sanctum\PersonalAccessToken::findToken($clean);
            if ($pat && $pat->tokenable) return $pat->tokenable;
        }
        return null;
    }

    /**
     * GET /api/earnings/dashboard
     * Complete Host / Co-Host R-Coin Earnings Dashboard
     */
    public function dashboard(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);

        $wallet = $this->earningsService->getOrCreateWallet($user->id);
        $settings = MonetizationSetting::current();

        $baseCredits = CreatorEarningsLedger::where('recipient_id', $user->id)
            ->where('entry_type', 'gift_earning');

        $todayEarnings = (float) (clone $baseCredits)->whereDate('created_at', today())->sum('rcoins_amount');
        $weeklyEarnings = (float) (clone $baseCredits)->where('created_at', '>=', now()->startOfWeek())->sum('rcoins_amount');
        $monthlyEarnings = (float) (clone $baseCredits)->where('created_at', '>=', now()->startOfMonth())->sum('rcoins_amount');

        $mainHostEarnings = (float) (clone $baseCredits)->where('recipient_role', 'main_host')->sum('rcoins_amount');
        $cohostEarnings = (float) (clone $baseCredits)->where('recipient_role', 'co_host')->sum('rcoins_amount');

        $history = CreatorEarningsLedger::with(['sender:id,name,display_name,account_id,avatar', 'gift:id,name,icon'])
            ->where('recipient_id', $user->id)
            ->latest()
            ->limit(50)
            ->get()
            ->map(fn($row) => [
                'id'                  => $row->id,
                'ledger_ref'          => $row->ledger_ref,
                'entry_type'          => $row->entry_type,
                'recipient_role'      => $row->recipient_role,
                'sender_name'         => $row->sender?->display_name ?? $row->sender?->name,
                'gift_name'           => $row->gift?->name,
                'quantity'            => $row->quantity,
                'diamond_value'       => (float) $row->diamond_value,
                'commission_percent'  => (float) $row->commission_percent,
                'rcoins_amount'       => (float) $row->rcoins_amount,
                'balance_after'       => (float) $row->balance_after,
                'note'                => $row->note,
                'created_at'          => $row->created_at?->toIso8601String(),
            ]);

        $withdrawals = CreatorWithdrawal::where('user_id', $user->id)->latest()->limit(30)->get();
        $methods = PaymentMethod::where('is_active', true)->pluck('name')->values();

        return response()->json([
            'status' => true,
            'data'   => [
                'diamond_spending_balance'  => (int) ($user->coins ?? 0),
                'currency_code'             => $user->currency_code ?: 'BDT',
                'currency_symbol'           => $user->currency_symbol ?: '৳',
                'total_lifetime_rcoins'     => (float) $wallet->total_lifetime_rcoins,
                'today_rcoins'              => $todayEarnings,
                'weekly_rcoins'             => $weeklyEarnings,
                'monthly_rcoins'            => $monthlyEarnings,
                'available_rcoins'          => (float) $wallet->available_rcoins,
                'pending_withdrawal_rcoins' => (float) $wallet->pending_withdrawal_rcoins,
                'total_withdrawn_rcoins'    => (float) $wallet->total_withdrawn_rcoins,
                'total_gifts_received'      => (int) $wallet->total_gifts_received,
                'main_host_rcoins'          => $mainHostEarnings,
                'cohost_rcoins'             => $cohostEarnings,
                'rules'                     => [
                    'platform_commission_percent' => (float) $settings->platform_commission_percent,
                    'creator_share_percent'       => round(100 - (float) $settings->platform_commission_percent, 2),
                    'diamond_to_rcoin_rate'       => (float) $settings->diamond_to_rcoin_rate,
                    'rcoin_to_currency_rate'      => (float) $settings->rcoin_to_currency_rate,
                    'min_withdrawal_rcoins'       => (int) $settings->min_withdrawal_rcoins,
                    'max_withdrawal_rcoins'       => (int) $settings->max_withdrawal_rcoins,
                ],
                'payment_methods'           => $methods,
                'history'                   => $history,
                'withdrawals'               => $withdrawals,
            ],
        ]);
    }

    /**
     * POST /api/earnings/withdraw
     */
    public function submitWithdrawal(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);

        $validated = $request->validate([
            'rcoins_amount'       => 'required|numeric|min:1',
            'payment_method'      => 'required|string|max:60',
            'account_holder_name' => 'required|string|max:150',
            'account_number'      => 'required|string|max:150',
        ]);

        try {
            $withdrawal = $this->earningsService->requestWithdrawal($user, $validated);
            return response()->json([
                'status'  => true,
                'message' => 'Withdrawal request submitted and R-Coins reserved for verification!',
                'data'    => $withdrawal,
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status'  => false,
                'message' => collect($e->errors())->flatten()->first() ?? 'Validation error',
            ], 422);
        }
    }
}
