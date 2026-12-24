<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\LeaderboardResult;
use App\Models\LeaderboardReward;
use App\Models\LeaderboardRewardClaim;
use App\Services\LeaderboardService;
use Illuminate\Http\Request;

class LeaderboardApiController extends Controller
{
    public function __construct(private readonly LeaderboardService $leaderboardService)
    {
    }

    /**
     * GET /api/leaderboard  (and legacy /api/ranks/leaderboard)
     * Query params: category (svip|rich|charm), period (daily|weekly|monthly), page, limit
     */
    public function getLeaderboard(Request $request)
    {
        $category = strtolower($request->query('category', 'rich'));
        $period = strtolower($request->query('period', 'daily'));
        $page = max(1, (int) $request->query('page', 1));
        $limit = min(max((int) $request->query('limit', 50), 10), 100);
        $currentUserId = auth('sanctum')->id() ?? ($request->query('user_id') ? (int) $request->query('user_id') : null);

        $data = $this->leaderboardService->getLeaderboardData(
            category: $category,
            periodType: $period,
            page: $page,
            perPage: $limit,
            currentUserId: $currentUserId
        );

        // Include existing stage theme configuration
        $rankBgImage = AppSetting::get('rank_screen_bg_image', 'uploads/rank_badges/rank_leaderboard_bg.png');
        $rankBgEnabled = (bool) filter_var(AppSetting::get('rank_screen_bg_enabled', '1'), FILTER_VALIDATE_BOOLEAN);
        $rankThemeColor = AppSetting::get('rank_screen_theme_color', '#8B5CF6');
        $rankBgUrl = ($rankBgEnabled && !empty($rankBgImage))
            ? (str_starts_with($rankBgImage, 'http') ? $rankBgImage : asset($rankBgImage))
            : null;

        $data['theme'] = [
            'background_image_url'  => $rankBgUrl,
            'is_background_enabled' => $rankBgEnabled,
            'accent_color'          => $rankThemeColor,
            'theme_name'            => 'royal_svip_dark',
        ];
        $data['background_image_url'] = $rankBgUrl;

        return response()->json($data);
    }

    /**
     * GET /api/leaderboard/me
     */
    public function myRank(Request $request)
    {
        $user = $request->user();
        $category = strtolower($request->query('category', 'rich'));
        $period = strtolower($request->query('period', 'daily'));
        $bounds = $this->leaderboardService->getPeriodBounds($period);
        $scoreUnit = $category === 'svip' ? 'SVIP Points' : 'Diamonds';

        $myRank = $this->leaderboardService->calculateMyRank($user->id, $category, $period, $bounds, true, $scoreUnit);

        return response()->json([
            'status'     => true,
            'success'    => true,
            'category'   => $category,
            'period'     => $period,
            'period_end' => $bounds['period_end_iso'],
            'countdown'  => $bounds['countdown'],
            'my_rank'    => $myRank,
        ]);
    }

    /**
     * GET /api/leaderboard/rewards
     */
    public function rewards(Request $request)
    {
        $category = $request->query('category');
        $period = $request->query('period');

        $query = LeaderboardReward::where('status', true)
            ->orderBy('category')
            ->orderBy('period_type')
            ->orderBy('rank_from');

        if ($category && in_array(strtolower($category), LeaderboardService::CATEGORIES, true)) {
            $query->where('category', strtolower($category));
        }
        if ($period && in_array(strtolower($period), LeaderboardService::PERIODS, true)) {
            $query->where('period_type', strtolower($period));
        }

        $userId = auth('sanctum')->id();
        $claimable = [];
        $claims = [];

        if ($userId) {
            $claimable = LeaderboardResult::where('user_id', $userId)
                ->where('reward_status', 'available')
                ->where('reward_amount', '>', 0)
                ->orderByDesc('period_start')
                ->get();

            $claims = LeaderboardRewardClaim::with('result')
                ->where('user_id', $userId)
                ->orderByDesc('claimed_at')
                ->limit(30)
                ->get();
        }

        return response()->json([
            'status'            => true,
            'success'           => true,
            'rewards'           => $query->get(),
            'claimable_results' => $claimable,
            'claim_history'     => $claims,
        ]);
    }

    /**
     * GET /api/leaderboard/history
     */
    public function history(Request $request)
    {
        $userId = auth('sanctum')->id();
        $category = $request->query('category');
        $period = $request->query('period');

        $query = LeaderboardResult::with('user:id,name,display_name,avatar,country,country_flag,level')
            ->orderByDesc('period_start')
            ->orderBy('final_rank');

        if ($request->boolean('mine') && $userId) {
            $query->where('user_id', $userId);
        }
        if ($category && in_array(strtolower($category), LeaderboardService::CATEGORIES, true)) {
            $query->where('category', strtolower($category));
        }
        if ($period && in_array(strtolower($period), LeaderboardService::PERIODS, true)) {
            $query->where('period_type', strtolower($period));
        }

        $results = $query->paginate(min(50, max(10, (int) $request->query('limit', 30))));

        return response()->json([
            'status'  => true,
            'success' => true,
            'history' => $results->items(),
            'pagination' => [
                'current_page' => $results->currentPage(),
                'last_page'    => $results->lastPage(),
                'total'        => $results->total(),
            ],
        ]);
    }

    /**
     * POST /api/leaderboard/claim
     */
    public function claim(Request $request)
    {
        $validated = $request->validate([
            'result_id' => 'required|integer|exists:leaderboard_results,id',
        ]);

        $res = $this->leaderboardService->claimReward($request->user(), (int) $validated['result_id']);

        return response()->json([
            'status'  => true,
            'success' => true,
            'message' => 'Ranking reward claimed successfully!',
            'claim'   => $res['claim'],
            'result'  => $res['result'],
        ]);
    }
}
