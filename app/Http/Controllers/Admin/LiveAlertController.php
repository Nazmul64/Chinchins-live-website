<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LiveAlertController extends Controller
{
    /**
     * GET /admin/live-alerts
     * Lightweight real-time AJAX poller for Admin Panel Deposit & Withdrawal notifications (zero refresh).
     */
    public function poll(): JsonResponse
    {
        $pendingDeposits = 0;
        $latestDeposit = null;
        if (Schema::hasTable('deposit_requests')) {
            $pendingDeposits = (int) DB::table('deposit_requests')->where('status', 'pending')->count();
            $d = DB::table('deposit_requests as dr')
                ->leftJoin('users as u', 'u.id', '=', 'dr.user_id')
                ->where('dr.status', 'pending')
                ->orderByDesc('dr.id')
                ->select(['dr.id', 'dr.amount', 'dr.coins', 'dr.payment_method', 'dr.transaction_id', 'u.name as user_name'])
                ->first();
            if ($d) {
                $latestDeposit = [
                    'id'        => (int) $d->id,
                    'user_name' => $d->user_name ?: 'Customer',
                    'amount'    => $d->amount,
                    'coins'     => (int) ($d->coins ?? 0),
                    'method'    => $d->payment_method ?: 'bKash',
                    'trx_id'    => $d->transaction_id ?: '',
                ];
            }
        }

        $pendingWithdrawals = 0;
        $latestWithdrawal = null;
        if (Schema::hasTable('withdraw_requests')) {
            $pendingWithdrawals = (int) DB::table('withdraw_requests')->where('status', 'pending')->count();
            $w = DB::table('withdraw_requests as wr')
                ->leftJoin('users as u', 'u.id', '=', 'wr.user_id')
                ->where('wr.status', 'pending')
                ->orderByDesc('wr.id')
                ->select(['wr.id', 'wr.coins', 'wr.net_payable_amount', 'wr.payment_method_name', 'u.name as user_name'])
                ->first();
            if ($w) {
                $latestWithdrawal = [
                    'id'        => (int) $w->id,
                    'user_name' => $w->user_name ?: 'User',
                    'coins'     => (int) ($w->coins ?? 0),
                    'amount'    => $w->net_payable_amount ?? 0,
                    'method'    => $w->payment_method_name ?: 'bKash',
                ];
            }
        }

        $pendingHostWithdrawals = 0;
        $latestHostWithdrawal = null;
        if (Schema::hasTable('creator_withdrawals')) {
            $pendingHostWithdrawals = (int) DB::table('creator_withdrawals')->where('status', 'pending')->count();
            $hw = DB::table('creator_withdrawals as cw')
                ->leftJoin('users as u', 'u.id', '=', 'cw.user_id')
                ->where('cw.status', 'pending')
                ->orderByDesc('cw.id')
                ->select(['cw.id', 'cw.rcoins_amount', 'cw.payment_method', 'cw.reference_code', 'u.name as user_name'])
                ->first();
            if ($hw) {
                $latestHostWithdrawal = [
                    'id'        => (int) $hw->id,
                    'user_name' => $hw->user_name ?: 'Host',
                    'diamonds'  => (float) ($hw->rcoins_amount ?? 0),
                    'method'    => $hw->payment_method ?: 'bKash',
                    'ref'       => $hw->reference_code ?: '',
                ];
            }
        }

        $pendingReports = 0;
        $latestReport = null;
        if (Schema::hasTable('user_reports')) {
            $pendingReports = (int) DB::table('user_reports')->where('status', 'pending')->count();
            $rp = DB::table('user_reports as ur')
                ->leftJoin('users as u', 'u.id', '=', 'ur.reporter_id')
                ->where('ur.status', 'pending')
                ->orderByDesc('ur.id')
                ->select(['ur.id', 'ur.reason', 'u.name as reporter_name'])
                ->first();
            if ($rp) {
                $latestReport = [
                    'id'            => (int) $rp->id,
                    'reporter_name' => $rp->reporter_name ?: 'User',
                    'reason'        => $rp->reason ?: 'User Report',
                ];
            }
        }

        return response()->json([
            'status'                   => true,
            'pending_deposits'         => $pendingDeposits,
            'latest_deposit'           => $latestDeposit,
            'pending_withdrawals'      => $pendingWithdrawals,
            'latest_withdrawal'        => $latestWithdrawal,
            'pending_host_withdrawals' => $pendingHostWithdrawals,
            'latest_host_withdrawal'   => $latestHostWithdrawal,
            'pending_reports'          => $pendingReports,
            'latest_report'            => $latestReport,
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }
}
