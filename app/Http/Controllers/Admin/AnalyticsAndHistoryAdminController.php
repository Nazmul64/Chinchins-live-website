<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agency;
use App\Models\CallSession;
use App\Models\CoinPackage;
use App\Models\CoinTransaction;
use App\Models\DepositRequest;
use App\Models\FlaggedContent;
use App\Models\GiftTransaction;
use App\Models\Host;
use App\Models\HostAgencyWithdrawal;
use App\Models\LiveStream;
use App\Models\SocialPost;
use App\Models\User;
use App\Models\UserGift;
use App\Models\WithdrawRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AnalyticsAndHistoryAdminController extends Controller
{
    /* ==================== ANALYTICS & BUSINESS INTELLIGENCE ==================== */

    public function analytics(Request $request)
    {
        $from = $request->input('from');
        $to = $request->input('to');

        $appUsersQuery = User::whereNull('role_id')->where('email', 'not like', '%admin%');
        $totalUsers = (clone $appUsersQuery)->count();

        // Revenue MTD & Plans Purchased
        $revenueMtd = (float) (DepositRequest::where('status', 'approved')
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->sum('amount') ?: 0);
        $plansPurchased = DepositRequest::where('status', 'approved')->count();

        // Avg session length (minutes) from calls + live streams
        $avgCallSecs = (float) (CallSession::where('duration_seconds', '>', 0)->avg('duration_seconds') ?: 0);
        $avgSessionMinutes = round($avgCallSecs / 60, 2);

        // Churn rate (inactive/locked users ratio)
        $inactiveUsers = (clone $appUsersQuery)->where(fn($q) => $q->where('is_active', false)->orWhere('is_locked', true))->count();
        $churnRate = $totalUsers > 0 ? round(($inactiveUsers / $totalUsers) * 100, 2) : 0;

        // User Growth Trend (last 10 days with registrations)
        $growthRows = (clone $appUsersQuery)
            ->select(DB::raw('DATE(created_at) as d'), DB::raw('COUNT(*) as cnt'))
            ->where('created_at', '>=', now()->subDays(30))
            ->groupBy('d')
            ->orderBy('d')
            ->get();

        // Platform Distribution (Android vs iOS)
        $iosCount = (clone $appUsersQuery)->whereRaw('LOWER(COALESCE(device_type, "")) LIKE ?', ['%ios%'])->count();
        $androidCount = max(0, $totalUsers - $iosCount);

        // Top Countries (Users)
        $topCountries = (clone $appUsersQuery)
            ->select(DB::raw("COALESCE(NULLIF(country, ''), 'Unknown') as country_name"), DB::raw('COUNT(*) as cnt'))
            ->groupBy('country_name')
            ->orderByDesc('cnt')
            ->limit(8)
            ->get();

        // Revenue by Country
        $revenueByCountry = DepositRequest::where('deposit_requests.status', 'approved')
            ->join('users', 'users.id', '=', 'deposit_requests.user_id')
            ->select(DB::raw("COALESCE(NULLIF(users.country, ''), 'Unknown') as country_name"), DB::raw('SUM(deposit_requests.amount) as total_amount'))
            ->groupBy('country_name')
            ->orderByDesc('total_amount')
            ->limit(6)
            ->get();

        // Top 10 Coin Spenders
        $topSpenders = UserGift::select('sender_id', DB::raw('SUM(total_coins) as total_spent'))
            ->whereNotNull('sender_id')
            ->groupBy('sender_id')
            ->orderByDesc('total_spent')
            ->limit(10)
            ->with('sender')
            ->get();

        // Call Traffic Analytics
        $videoCallsCount = CallSession::where('call_type', 'video')->count();
        $audioCallsCount = CallSession::where('call_type', 'audio')->count();
        $callCoinsSpent = (int) (CallSession::sum('coins_deducted') ?: 0);
        $callDurationMin = round(((int) (CallSession::sum('duration_seconds') ?: 0)) / 60, 2);

        // Engagement Averages
        $avgLiveViews = round((float) (LiveStream::avg('viewer_count') ?: 0), 2);
        $postsBase = Schema::hasTable('social_posts') ? SocialPost::where('type', 'post') : null;
        $shortsBase = Schema::hasTable('social_posts') ? SocialPost::where('type', 'short') : null;
        $engagement = [
            'avg_live_views'  => $avgLiveViews,
            'post_views'      => $postsBase ? round((float) ((clone $postsBase)->avg('views_count') ?: 0), 2) : 0,
            'post_likes'      => $postsBase ? round((float) ((clone $postsBase)->avg('likes_count') ?: 0), 2) : 0,
            'post_comments'   => $postsBase ? round((float) ((clone $postsBase)->avg('comments_count') ?: 0), 2) : 0,
            'short_views'     => $shortsBase ? round((float) ((clone $shortsBase)->avg('views_count') ?: 0), 2) : 0,
            'short_likes'     => $shortsBase ? round((float) ((clone $shortsBase)->avg('likes_count') ?: 0), 2) : 0,
            'short_comments'  => $shortsBase ? round((float) ((clone $shortsBase)->avg('comments_count') ?: 0), 2) : 0,
        ];

        // Top Earning Hosts & Agencies
        $topHosts = User::whereNull('role_id')
            ->where('received_coins', '>', 0)
            ->orderByDesc('received_coins')
            ->limit(6)
            ->get();

        $topAgencies = Schema::hasTable('agencies')
            ? Agency::withCount('hosts')->orderByDesc('hosts_count')->limit(6)->get()
            : collect();

        // AI Flagged Content Status & Reasons
        $flagStats = Schema::hasTable('flagged_contents') ? [
            'pending'  => FlaggedContent::where('status', 'pending')->count(),
            'approved' => FlaggedContent::where('status', 'approved')->count(),
            'removed'  => FlaggedContent::where('status', 'removed')->count(),
        ] : ['pending' => 0, 'approved' => 0, 'removed' => 0];

        $flagReasons = Schema::hasTable('flagged_contents')
            ? FlaggedContent::select('content_type', DB::raw('COUNT(*) as cnt'))->groupBy('content_type')->get()
            : collect();

        // Inflow vs Outflow
        $coinInflow = (int) (CoinTransaction::where('amount', '>', 0)->sum('amount') ?: 0);
        $coinOutflow = (int) abs(CoinTransaction::where('amount', '<', 0)->sum('amount') ?: 0);

        return view('admin.analytics.index', compact(
            'totalUsers', 'revenueMtd', 'plansPurchased', 'avgSessionMinutes', 'churnRate',
            'growthRows', 'iosCount', 'androidCount', 'topCountries', 'revenueByCountry',
            'topSpenders', 'videoCallsCount', 'audioCallsCount', 'callCoinsSpent', 'callDurationMin',
            'engagement', 'topHosts', 'topAgencies', 'flagStats', 'flagReasons',
            'coinInflow', 'coinOutflow', 'from', 'to'
        ));
    }

    /* ==================== LIVE STREAM HISTORY ==================== */

    public function liveStreamHistory(Request $request)
    {
        $type = $request->input('type', 'all'); // all | video | audio | multi
        $search = trim((string) $request->input('search', ''));
        $dateFilter = $request->input('date');
        $perPage = min(100, max(10, (int) $request->input('per_page', 15)));

        $query = LiveStream::with('host');
        if ($type === 'video') {
            $query->where(fn($q) => $q->where('stream_type', 'video')->orWhereNull('stream_type'));
        } elseif ($type === 'audio') {
            $query->where('stream_type', 'audio');
        } elseif ($type === 'multi') {
            $query->where('stream_type', 'multi');
        }

        if ($dateFilter) {
            $query->whereDate('created_at', $dateFilter);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('channel_name', 'LIKE', "%{$search}%")
                  ->orWhere('title', 'LIKE', "%{$search}%")
                  ->orWhereHas('host', fn($u) => $u->where('name', 'LIKE', "%{$search}%")->orWhere('account_id', 'LIKE', "%{$search}%"));
            });
        }

        $sessions = $query->latest()->paginate($perPage)->withQueryString();

        $endedStreams = LiveStream::where('status', 'ended')->count();
        $endedToday = LiveStream::where('status', 'ended')->whereDate('updated_at', today())->count();
        $uniqueViewers = (int) (LiveStream::sum('viewer_count') ?: 0);
        $avgViewers = round((float) (LiveStream::avg('viewer_count') ?: 0), 0);
        $giftEarnings = Schema::hasTable('gift_transactions')
            ? (int) (GiftTransaction::whereNotNull('stream_id')->sum('total_coins') ?: 0)
            : 0;
        $avgDurationSecs = (int) (LiveStream::whereNotNull('ended_at')->whereNotNull('started_at')
            ->selectRaw('AVG(TIMESTAMPDIFF(SECOND, started_at, ended_at)) as avg_s')->value('avg_s') ?: 0);

        return view('admin.history.live_streams', compact(
            'sessions', 'type', 'search', 'dateFilter', 'perPage',
            'endedStreams', 'endedToday', 'uniqueViewers', 'avgViewers', 'giftEarnings', 'avgDurationSecs'
        ));
    }

    /* ==================== COIN HISTORY (5 TABS) ==================== */

    public function coinHistory(Request $request)
    {
        $tab = $request->input('tab', 'plan_buy'); // plan_buy | admin_add | admin_deduct | spend_gift | earned_gift
        $gateway = $request->input('gateway', 'all');
        $search = trim((string) $request->input('search', ''));
        $dateFilter = $request->input('date');
        $perPage = min(100, max(10, (int) $request->input('per_page', 15)));

        if ($tab === 'plan_buy') {
            $query = DepositRequest::with(['user', 'coinPackage', 'paymentMethod'])->where('status', 'approved');
            if ($gateway !== 'all') {
                $query->whereHas('paymentMethod', fn($m) => $m->where('name', $gateway));
            }
            if ($dateFilter) $query->whereDate('created_at', $dateFilter);
            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('transaction_id', 'LIKE', "%{$search}%")
                      ->orWhereHas('user', fn($u) => $u->where('name', 'LIKE', "%{$search}%")->orWhere('account_id', 'LIKE', "%{$search}%"));
                });
            }
            $rows = $query->latest()->paginate($perPage)->withQueryString();
        } elseif ($tab === 'admin_add' || $tab === 'admin_deduct') {
            $query = CoinTransaction::with('user');
            if ($tab === 'admin_add') {
                $query->where(fn($q) => $q->where('type', 'admin_add')->orWhere('amount', '>', 0));
            } else {
                $query->where(fn($q) => $q->where('type', 'admin_deduct')->orWhere('amount', '<', 0));
            }
            if ($dateFilter) $query->whereDate('created_at', $dateFilter);
            if ($search !== '') {
                $query->whereHas('user', fn($u) => $u->where('name', 'LIKE', "%{$search}%")->orWhere('account_id', 'LIKE', "%{$search}%"));
            }
            $rows = $query->latest()->paginate($perPage)->withQueryString();
        } else {
            // spend_gift | earned_gift
            $query = UserGift::with(['sender', 'user', 'gift']);
            if ($dateFilter) $query->whereDate('created_at', $dateFilter);
            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->whereHas('sender', fn($u) => $u->where('name', 'LIKE', "%{$search}%")->orWhere('account_id', 'LIKE', "%{$search}%"))
                      ->orWhereHas('user', fn($u) => $u->where('name', 'LIKE', "%{$search}%")->orWhere('account_id', 'LIKE', "%{$search}%"));
                });
            }
            $rows = $query->latest()->paginate($perPage)->withQueryString();
        }

        $gateways = \App\Models\PaymentMethod::pluck('name')->unique()->values();

        return view('admin.history.coin_history', compact('rows', 'tab', 'gateway', 'gateways', 'search', 'dateFilter', 'perPage'));
    }

    /* ==================== COIN PLANS (WITH SKU & FEATURED) ==================== */

    public function coinPlans(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $query = CoinPackage::query();
        if ($search !== '') {
            $query->where(fn($q) => $q->where('title', 'LIKE', "%{$search}%")->orWhere('coins', 'LIKE', "%{$search}%"));
        }
        $plans = $query->orderBy('coins')->paginate(24)->withQueryString();

        $totalCoinsSold = (int) (DepositRequest::where('status', 'approved')->sum('coins') ?: 0);
        $coinsSoldToday = (int) (DepositRequest::where('status', 'approved')->whereDate('created_at', today())->sum('coins') ?: 0);
        $totalEarned = (float) (DepositRequest::where('status', 'approved')->sum('amount') ?: 0);
        $earnedToday = (float) (DepositRequest::where('status', 'approved')->whereDate('created_at', today())->sum('amount') ?: 0);

        return view('admin.monetization.coin_plans', compact(
            'plans', 'search', 'totalCoinsSold', 'coinsSoldToday', 'totalEarned', 'earnedToday'
        ));
    }

    public function storeCoinPlan(Request $request)
    {
        $request->validate([
            'name'              => 'required|string|max:120',
            'coins'             => 'required|integer|min:1',
            'price'             => 'required|numeric|min:0',
            'store_product_key' => 'nullable|string|max:120',
        ]);

        $attrs = [
            'title'       => trim($request->name),
            'coins'       => (int) $request->coins,
            'price'       => (float) $request->price,
            'is_popular'  => $request->boolean('is_featured'),
            'is_active'   => true,
        ];
        if (Schema::hasColumn('coin_packages', 'store_product_key')) {
            $attrs['store_product_key'] = $request->input('store_product_key');
        }
        if (Schema::hasColumn('coin_packages', 'is_featured')) {
            $attrs['is_featured'] = $request->boolean('is_featured');
        }
        CoinPackage::create($attrs);

        return back()->with('success', "Coin Plan \"{$request->name}\" created!");
    }

    public function updateCoinPlan(Request $request, $id)
    {
        $plan = CoinPackage::findOrFail($id);
        $request->validate([
            'name'              => 'required|string|max:120',
            'coins'             => 'required|integer|min:1',
            'price'             => 'required|numeric|min:0',
            'store_product_key' => 'nullable|string|max:120',
        ]);

        $attrs = [
            'title'      => trim($request->name),
            'coins'      => (int) $request->coins,
            'price'      => (float) $request->price,
            'is_popular' => $request->boolean('is_featured'),
        ];
        if (Schema::hasColumn('coin_packages', 'store_product_key')) {
            $attrs['store_product_key'] = $request->input('store_product_key');
        }
        if (Schema::hasColumn('coin_packages', 'is_featured')) {
            $attrs['is_featured'] = $request->boolean('is_featured');
        }
        $plan->update($attrs);

        return back()->with('success', "Coin Plan \"{$plan->title}\" updated!");
    }

    public function toggleCoinPlanStatus($id)
    {
        $plan = CoinPackage::findOrFail($id);
        $plan->is_active = !$plan->is_active;
        $plan->save();
        return back()->with('success', 'Coin Plan status updated.');
    }

    public function toggleCoinPlanFeatured($id)
    {
        $plan = CoinPackage::findOrFail($id);
        if (Schema::hasColumn('coin_packages', 'is_featured')) {
            $plan->is_featured = !$plan->is_featured;
            $plan->save();
        }
        return back()->with('success', 'Coin Plan featured state updated.');
    }

    public function destroyCoinPlan($id)
    {
        CoinPackage::findOrFail($id)->delete();
        return back()->with('success', 'Coin Plan deleted.');
    }

    /* ==================== WITHDRAW MANAGE (USER / HOST / AGENCY) ==================== */

    public function withdrawManage(Request $request)
    {
        $roleTab = $request->input('role', 'user'); // user | host | agency
        $status = $request->input('status', 'pending'); // all | pending | approved | rejected
        $search = trim((string) $request->input('search', ''));
        $dateFilter = $request->input('date');
        $perPage = min(100, max(10, (int) $request->input('per_page', 15)));

        // Aggregate overall withdrawal stats across User & Host/Agency withdrawals
        $uApproved = WithdrawRequest::where('status', 'approved');
        $uPending = WithdrawRequest::where('status', 'pending');
        $uRejected = WithdrawRequest::where('status', 'rejected');

        $hasHA = Schema::hasTable('host_agency_withdrawals');
        $haTotal = $hasHA ? HostAgencyWithdrawal::count() : 0;
        $haApprovedCount = $hasHA ? HostAgencyWithdrawal::where('status', 'approved')->count() : 0;
        $haPendingCount = $hasHA ? HostAgencyWithdrawal::where('status', 'pending')->count() : 0;
        $haRejectedCount = $hasHA ? HostAgencyWithdrawal::where('status', 'rejected')->count() : 0;
        $haTotalAmt = $hasHA ? (float) (HostAgencyWithdrawal::sum('amount') ?: 0) : 0;
        $haApprovedAmt = $hasHA ? (float) (HostAgencyWithdrawal::where('status', 'approved')->sum('amount') ?: 0) : 0;
        $haPendingAmt = $hasHA ? (float) (HostAgencyWithdrawal::where('status', 'pending')->sum('amount') ?: 0) : 0;
        $haRejectedAmt = $hasHA ? (float) (HostAgencyWithdrawal::where('status', 'rejected')->sum('amount') ?: 0) : 0;

        $stats = [
            'total_requests'    => WithdrawRequest::count() + $haTotal,
            'approved_count'    => (clone $uApproved)->count() + $haApprovedCount,
            'pending_count'     => (clone $uPending)->count() + $haPendingCount,
            'rejected_count'    => (clone $uRejected)->count() + $haRejectedCount,
            'total_amount'      => (float) (WithdrawRequest::sum('net_payable_amount') ?: 0) + $haTotalAmt,
            'approved_amount'   => (float) ((clone $uApproved)->sum('net_payable_amount') ?: 0) + $haApprovedAmt,
            'pending_amount'    => (float) ((clone $uPending)->sum('net_payable_amount') ?: 0) + $haPendingAmt,
            'rejected_amount'   => (float) ((clone $uRejected)->sum('net_payable_amount') ?: 0) + $haRejectedAmt,
            'total_coins'       => (int) (WithdrawRequest::sum('coins') ?: 0),
            'approved_coins'    => (int) ((clone $uApproved)->sum('coins') ?: 0),
            'pending_coins'     => (int) ((clone $uPending)->sum('coins') ?: 0),
            'rejected_coins'    => (int) ((clone $uRejected)->sum('coins') ?: 0),
        ];

        if ($roleTab === 'user' || !$hasHA) {
            $query = WithdrawRequest::with('user');
            if ($status !== 'all') $query->where('status', $status);
            if ($dateFilter) $query->whereDate('created_at', $dateFilter);
            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('id', $search)
                      ->orWhereHas('user', fn($u) => $u->where('name', 'LIKE', "%{$search}%")->orWhere('account_id', 'LIKE', "%{$search}%"));
                });
            }
            $requests = $query->latest()->paginate($perPage)->withQueryString();
            $isHostAgencyModel = false;
        } else {
            $query = HostAgencyWithdrawal::with(['requestedByUser']);
            $query->where('owner_type', $roleTab === 'agency' ? 'agency' : 'host');
            if ($status !== 'all') $query->where('status', $status);
            if ($dateFilter) $query->whereDate('created_at', $dateFilter);
            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('id', $search)
                      ->orWhere('account_holder_name', 'LIKE', "%{$search}%")
                      ->orWhere('account_number', 'LIKE', "%{$search}%")
                      ->orWhereHas('requestedByUser', fn($u) => $u->where('name', 'LIKE', "%{$search}%")->orWhere('account_id', 'LIKE', "%{$search}%"));
                });
            }
            $requests = $query->latest()->paginate($perPage)->withQueryString();
            $isHostAgencyModel = true;
        }

        return view('admin.monetization.withdraw_manage', compact(
            'requests', 'stats', 'roleTab', 'status', 'search', 'dateFilter', 'perPage', 'isHostAgencyModel'
        ));
    }
}
