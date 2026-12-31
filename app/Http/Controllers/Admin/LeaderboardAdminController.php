<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LeaderboardAuditLog;
use App\Models\LeaderboardCategory;
use App\Models\LeaderboardRankMedal;
use App\Models\LeaderboardResult;
use App\Models\LeaderboardReward;
use App\Models\LeaderboardRewardClaim;
use App\Models\SvipMembership;
use App\Models\SvipPackage;
use App\Models\User;
use App\Services\LeaderboardService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class LeaderboardAdminController extends Controller
{
    public function __construct(private readonly LeaderboardService $leaderboardService)
    {
    }

    public function index(Request $request)
    {
        $tab = $request->query('tab', 'rankings');
        $category = strtolower($request->query('category', 'svip'));
        $period = strtolower($request->query('period', 'daily'));
        $search = trim((string) $request->query('q', ''));

        $categories = LeaderboardCategory::orderByRaw("FIELD(name, 'svip', 'rich', 'charm')")->get();
        $boardData = $this->leaderboardService->getLeaderboardData($category, $period, 1, 50);

        $rankings = collect($boardData['leaderboard'] ?? []);
        if ($search !== '') {
            $needle = mb_strtolower($search);
            $rankings = $rankings->filter(function ($r) use ($needle) {
                return str_contains(mb_strtolower($r['name'] ?? ''), $needle)
                    || str_contains((string) ($r['user_id'] ?? ''), $needle)
                    || str_contains(mb_strtolower((string) ($r['account_id'] ?? '')), $needle);
            })->values();
        }

        $rewards = LeaderboardReward::orderBy('category')
            ->orderBy('period_type')
            ->orderBy('rank_from')
            ->get();

        $packages = SvipPackage::orderBy('svip_level')->orderBy('sort_order')->get();
        $activeMemberships = SvipMembership::with(['user', 'package'])
            ->where('membership_status', 'active')
            ->where('expire_at', '>', now())
            ->orderByDesc('svip_level')
            ->limit(50)
            ->get();
        $expiredMemberships = SvipMembership::with(['user', 'package'])
            ->where(function ($q) {
                $q->where('membership_status', '!=', 'active')->orWhere('expire_at', '<=', now());
            })
            ->orderByDesc('expire_at')
            ->limit(50)
            ->get();

        $results = LeaderboardResult::with('user')->orderByDesc('period_start')->orderBy('final_rank')->limit(60)->get();
        $claims = LeaderboardRewardClaim::with(['user', 'result'])->orderByDesc('claimed_at')->limit(60)->get();
        $auditLogs = LeaderboardAuditLog::with(['admin', 'targetUser'])->orderByDesc('created_at')->limit(60)->get();
        $rankMedals = LeaderboardRankMedal::orderBy('rank_position')->get();
        $users = User::orderBy('name')->limit(100)->get(['id', 'name', 'display_name', 'email']);

        return view('admin.leaderboard.index', compact(
            'tab',
            'category',
            'period',
            'search',
            'categories',
            'boardData',
            'rankings',
            'rewards',
            'packages',
            'activeMemberships',
            'expiredMemberships',
            'results',
            'claims',
            'auditLogs',
            'rankMedals',
            'users'
        ));
    }

    public function updateCategory(Request $request, int $id)
    {
        $cat = LeaderboardCategory::findOrFail($id);
        $cat->update([
            'status'                => $request->boolean('status'),
            'auto_reward'           => $request->boolean('auto_reward'),
            'auto_claim'            => $request->boolean('auto_claim'),
            'exclude_blocked_users' => $request->boolean('exclude_blocked_users'),
        ]);

        $this->leaderboardService->logAudit(auth()->id(), 'category_settings_updated', null, $cat->name, $cat->only([
            'status', 'auto_reward', 'auto_claim', 'exclude_blocked_users',
        ]));

        return back()->with('success', strtoupper($cat->name) . ' leaderboard settings updated.');
    }

    public function awardScore(Request $request)
    {
        $validated = $request->validate([
            'user_id'  => 'required|integer|exists:users,id',
            'category' => 'required|in:svip,rich,charm',
            'score'    => 'required|numeric|min:1',
            'reason'   => 'nullable|string|max:200',
        ]);

        $this->leaderboardService->addScore(
            userId: (int) $validated['user_id'],
            category: $validated['category'],
            score: (float) $validated['score'],
            sourceType: 'admin_award',
            sourceId: auth()->id(),
            idempotencyKey: 'admin_award_' . auth()->id() . '_' . $validated['user_id'] . '_' . uniqid(),
            meta: ['reason' => $validated['reason'] ?? 'Admin bonus award']
        );

        $this->leaderboardService->logAudit(
            auth()->id(),
            'admin_award_score',
            (int) $validated['user_id'],
            $validated['category'],
            $validated
        );

        return back()->with('success', 'Score awarded and logged in Audit Trail.');
    }

    public function storeReward(Request $request)
    {
        $validated = $request->validate([
            'category'     => 'required|in:svip,rich,charm',
            'period_type'  => 'required|in:daily,weekly,monthly',
            'rank_from'    => 'required|integer|min:1',
            'rank_to'      => 'required|integer|gte:rank_from',
            'reward_type'  => 'required|in:diamonds,svip_points,badge,frame',
            'reward_value' => 'required|numeric|min:0',
            'badge_name'   => 'nullable|string|max:120',
            'title'        => 'nullable|string|max:120',
        ]);

        $reward = LeaderboardReward::create($validated + ['status' => true]);
        $this->leaderboardService->logAudit(auth()->id(), 'reward_created', null, $reward->category, $reward->toArray());

        return back()->with('success', 'Leaderboard reward tier saved.');
    }

    public function updateReward(Request $request, int $id)
    {
        $reward = LeaderboardReward::findOrFail($id);
        $validated = $request->validate([
            'category'     => 'required|in:svip,rich,charm',
            'period_type'  => 'required|in:daily,weekly,monthly',
            'rank_from'    => 'required|integer|min:1',
            'rank_to'      => 'required|integer|gte:rank_from',
            'reward_type'  => 'required|in:diamonds,svip_points,badge,frame',
            'reward_value' => 'required|numeric|min:0',
            'badge_name'   => 'nullable|string|max:120',
            'title'        => 'nullable|string|max:120',
        ]);

        $reward->update($validated + ['status' => $request->boolean('status', true)]);
        $this->leaderboardService->logAudit(auth()->id(), 'reward_updated', null, $reward->category, $reward->toArray());

        return back()->with('success', 'Leaderboard reward tier updated.');
    }

    public function destroyReward(int $id)
    {
        $reward = LeaderboardReward::findOrFail($id);
        $this->leaderboardService->logAudit(auth()->id(), 'reward_deleted', null, $reward->category, $reward->toArray());
        $reward->delete();

        return back()->with('success', 'Reward tier deleted.');
    }

    public function storePackage(Request $request)
    {
        $validated = $request->validate([
            'name'           => 'required|string|max:80',
            'price'          => 'required|numeric|min:0',
            'duration_days'  => 'required|integer|min:1',
            'svip_level'     => 'required|integer|min:1|max:20',
            'svip_points'    => 'required|integer|min:0',
            'nickname_color' => 'nullable|string|max:32',
            'benefits_text'  => 'nullable|string',
        ]);

        $benefits = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($validated['benefits_text'] ?? '')))));

        $pkg = SvipPackage::create([
            'name'           => $validated['name'],
            'slug'           => Str::slug($validated['name']) . '-' . rand(100, 999),
            'price'          => $validated['price'],
            'duration_days'  => $validated['duration_days'],
            'svip_level'     => $validated['svip_level'],
            'svip_points'    => $validated['svip_points'],
            'nickname_color' => $validated['nickname_color'] ?: '#FFD700',
            'benefits'       => $benefits,
            'status'         => true,
            'sort_order'     => $validated['svip_level'],
        ]);

        $this->leaderboardService->logAudit(auth()->id(), 'svip_package_created', null, 'svip', $pkg->toArray());

        return back()->with('success', "SVIP Package '{$pkg->name}' created.");
    }

    public function updatePackage(Request $request, int $id)
    {
        $pkg = SvipPackage::findOrFail($id);
        $validated = $request->validate([
            'name'           => 'required|string|max:80',
            'price'          => 'required|numeric|min:0',
            'duration_days'  => 'required|integer|min:1',
            'svip_level'     => 'required|integer|min:1|max:50',
            'svip_points'    => 'required|integer|min:0',
            'nickname_color' => 'nullable|string|max:32',
            'benefits_text'  => 'nullable|string',
        ]);

        $benefits = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($validated['benefits_text'] ?? '')))));

        $pkg->update([
            'name'           => $validated['name'],
            'price'          => $validated['price'],
            'duration_days'  => $validated['duration_days'],
            'svip_level'     => $validated['svip_level'],
            'svip_points'    => $validated['svip_points'],
            'nickname_color' => ($validated['nickname_color'] ?? null) ?: '#FFD700',
            'benefits'       => $benefits,
            'status'         => $request->boolean('status', true),
            'sort_order'     => $validated['svip_level'],
        ]);

        $this->leaderboardService->logAudit(auth()->id(), 'svip_package_updated', null, 'svip', $pkg->toArray());

        return back()->with('success', "SVIP Package '{$pkg->name}' updated.");
    }

    public function destroyPackage(int $id)
    {
        $pkg = SvipPackage::findOrFail($id);
        $name = $pkg->name;
        $this->leaderboardService->logAudit(auth()->id(), 'svip_package_deleted', null, 'svip', $pkg->toArray());
        $pkg->delete();
        return back()->with('success', "SVIP Package '{$name}' deleted.");
    }

    public function togglePackage(int $id)
    {
        $pkg = SvipPackage::findOrFail($id);
        $pkg->update(['status' => !$pkg->status]);
        $this->leaderboardService->logAudit(auth()->id(), 'svip_package_toggled', null, 'svip', [
            'package_id' => $pkg->id,
            'status'     => $pkg->status,
        ]);

        return back()->with('success', "SVIP Package '{$pkg->name}' status updated.");
    }

    public function storeMedal(Request $request)
    {
        $validated = $request->validate([
            'rank_position' => 'required|integer|min:1|max:100',
            'title'         => 'nullable|string|max:80',
            'image'         => 'required|file|mimes:png,jpg,jpeg,webp,svg,gif,mp4,webm,mov|max:20480',
        ]);

        $pos = (int) $validated['rank_position'];
        $file = $request->file('image');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
        $filename = "rank_{$pos}_" . time() . ".{$ext}";
        $destDir = public_path('uploads/rank_badges');
        if (!is_dir($destDir)) {
            mkdir($destDir, 0775, true);
        }
        $file->move($destDir, $filename);

        $medal = LeaderboardRankMedal::updateOrCreate(
            ['rank_position' => $pos],
            [
                'title'      => $validated['title'] ?: "Rank #{$pos} Medal",
                'image_path' => "uploads/rank_badges/{$filename}",
                'is_active'  => true,
            ]
        );

        $this->leaderboardService->logAudit(auth()->id(), 'rank_medal_updated', null, 'all', [
            'rank_position' => $pos,
            'image_path'    => $medal->image_path,
        ]);

        return back()->with('success', "Rank #{$pos} medal image updated and synced live to Flutter app!");
    }

    public function toggleMedal(int $id)
    {
        $medal = LeaderboardRankMedal::findOrFail($id);
        $medal->update(['is_active' => !$medal->is_active]);
        return back()->with('success', "Rank #{$medal->rank_position} medal visibility updated.");
    }

    public function destroyMedal(int $id)
    {
        $medal = LeaderboardRankMedal::findOrFail($id);
        $pos = $medal->rank_position;
        $medal->delete();
        return back()->with('success', "Rank #{$pos} medal deleted.");
    }

    public function finalizeNow(Request $request)
    {
        $period = $request->input('period', 'daily');
        $count = $this->leaderboardService->finalizePeriod($period);
        $expired = $this->leaderboardService->expireOverdueMemberships();

        $this->leaderboardService->logAudit(auth()->id(), 'manual_period_finalize', null, 'all', [
            'period'          => $period,
            'finalized_count' => $count,
            'expired_svip'    => $expired,
        ]);

        return back()->with('success', "Finalized {$count} {$period} results and expired {$expired} overdue SVIP memberships.");
    }
}
