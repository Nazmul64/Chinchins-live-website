<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CreatorEarningsLedger;
use App\Models\CreatorWithdrawal;
use App\Models\MonetizationSetting;
use App\Services\CreatorEarningsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MonetizationAdminController extends Controller
{
    public function __construct(
        protected CreatorEarningsService $earningsService
    ) {}

    public function index(Request $request)
    {
        $settings = MonetizationSetting::current();
        $tab = $request->input('tab', 'ledger'); // ledger | withdrawals

        $base = CreatorEarningsLedger::where('entry_type', 'gift_earning');
        $reports = [
            'today_diamonds'       => (float) (clone $base)->whereDate('created_at', today())->sum('diamond_value'),
            'today_commission'     => (float) (clone $base)->whereDate('created_at', today())->sum('commission_diamonds'),
            'today_rcoins'         => (float) (clone $base)->whereDate('created_at', today())->sum('rcoins_amount'),
            'weekly_diamonds'      => (float) (clone $base)->where('created_at', '>=', now()->startOfWeek())->sum('diamond_value'),
            'weekly_rcoins'        => (float) (clone $base)->where('created_at', '>=', now()->startOfWeek())->sum('rcoins_amount'),
            'monthly_diamonds'     => (float) (clone $base)->where('created_at', '>=', now()->startOfMonth())->sum('diamond_value'),
            'monthly_commission'   => (float) (clone $base)->where('created_at', '>=', now()->startOfMonth())->sum('commission_diamonds'),
            'monthly_rcoins'       => (float) (clone $base)->where('created_at', '>=', now()->startOfMonth())->sum('rcoins_amount'),
            'cohost_rcoins_total'  => (float) (clone $base)->where('recipient_role', 'co_host')->sum('rcoins_amount'),
            'pending_withdrawals'  => CreatorWithdrawal::whereIn('status', ['pending', 'approved', 'processing'])->count(),
        ];

        $ledger = CreatorEarningsLedger::with(['sender', 'recipient', 'gift'])->latest()->paginate(20)->withQueryString();
        $withdrawals = CreatorWithdrawal::with(['user', 'processor'])->latest()->paginate(20)->withQueryString();

        return view('admin.monetization.rules', compact('settings', 'reports', 'ledger', 'withdrawals', 'tab'));
    }

    public function updateRules(Request $request)
    {
        $validated = $request->validate([
            'platform_commission_percent' => 'required|numeric|min:0|max:95',
            'diamond_to_rcoin_rate'       => 'required|numeric|min:0.0001|max:1000',
            'rcoin_to_currency_rate'      => 'required|numeric|min:0.0001|max:1000',
            'min_withdrawal_rcoins'       => 'required|integer|min:1',
            'max_withdrawal_rcoins'       => 'required|integer|gte:min_withdrawal_rcoins',
            'allow_cohost_direct_gifts'   => 'nullable|boolean',
        ]);

        $settings = MonetizationSetting::current();
        $settings->update([
            'platform_commission_percent' => $validated['platform_commission_percent'],
            'diamond_to_rcoin_rate'       => $validated['diamond_to_rcoin_rate'],
            'rcoin_to_currency_rate'      => $validated['rcoin_to_currency_rate'],
            'min_withdrawal_rcoins'       => $validated['min_withdrawal_rcoins'],
            'max_withdrawal_rcoins'       => $validated['max_withdrawal_rcoins'],
            'allow_cohost_direct_gifts'   => $request->boolean('allow_cohost_direct_gifts'),
            'updated_by'                  => Auth::id(),
        ]);

        return back()->with('success', 'Monetization & Diamond-to-R-Coin conversion rules updated!');
    }

    public function updateWithdrawalStatus(Request $request, int $id)
    {
        $request->validate([
            'status'     => 'required|in:approved,processing,completed,rejected',
            'admin_note' => 'nullable|string|max:500',
        ]);

        $withdrawal = CreatorWithdrawal::findOrFail($id);
        $this->earningsService->updateWithdrawalStatus(
            $withdrawal,
            $request->status,
            (int) Auth::id(),
            $request->input('admin_note')
        );

        return back()->with('success', "Withdrawal {$withdrawal->reference_code} updated to " . ucfirst($request->status) . '.');
    }
}
