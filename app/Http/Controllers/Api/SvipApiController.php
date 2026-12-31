<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SvipLevel;
use App\Models\SvipMembership;
use App\Models\SvipMonthlyPoint;
use App\Models\SvipPackage;
use App\Models\SvipPointTransaction;
use App\Models\SvipUpgradeHistory;
use App\Services\LeaderboardService;
use App\Services\SvipMembershipService;
use Illuminate\Http\Request;

class SvipApiController extends Controller
{
    public function __construct(
        private readonly LeaderboardService $leaderboardService,
        private readonly SvipMembershipService $svipService
    ) {
    }

    /**
     * GET /api/svip/overview — Current Membership + Monthly Points Progress + SVIP0..SVIP8 Levels
     */
    public function overview(Request $request)
    {
        return response()->json($this->svipService->getOverview($request->user()));
    }

    /**
     * GET /api/svip/levels — All SVIP0..SVIP8 Levels with Privileges
     */
    public function levels(Request $request)
    {
        $userId = auth('sanctum')->id();
        $activeLevel = $userId ? $this->svipService->getUserActiveLevelNumber($userId) : 0;
        $monthlyPts = $userId
            ? (int) (SvipMonthlyPoint::where('user_id', $userId)->where('month', $this->svipService->currentMonth())->value('total_points') ?? 0)
            : 0;

        $levels = SvipLevel::with(['levelPrivileges.privilege', 'assets'])
            ->where('status', true)
            ->orderBy('level_number')
            ->get()
            ->map(fn (SvipLevel $lvl) => $this->svipService->formatLevel($lvl, $activeLevel, $monthlyPts))
            ->values();

        return response()->json([
            'status'  => true,
            'success' => true,
            'levels'  => $levels,
        ]);
    }

    /**
     * GET /api/svip/levels/{id} — Single Level Details
     */
    public function levelDetails(Request $request, int $id)
    {
        $userId = auth('sanctum')->id();
        $activeLevel = $userId ? $this->svipService->getUserActiveLevelNumber($userId) : 0;
        $monthlyPts = $userId
            ? (int) (SvipMonthlyPoint::where('user_id', $userId)->where('month', $this->svipService->currentMonth())->value('total_points') ?? 0)
            : 0;

        $lvl = SvipLevel::with(['levelPrivileges.privilege', 'assets'])
            ->where('id', $id)
            ->orWhere('level_number', $id)
            ->firstOrFail();

        return response()->json([
            'status'  => true,
            'success' => true,
            'level'   => $this->svipService->formatLevel($lvl, $activeLevel, $monthlyPts),
        ]);
    }

    /**
     * GET /api/svip/privileges — Current User's Active Privileges (backend validated)
     */
    public function privileges(Request $request)
    {
        $overview = $this->svipService->getOverview($request->user());
        $currentNum = $overview['current_level_number'];
        $currentLevelData = collect($overview['levels'])->firstWhere('level_number', $currentNum);

        return response()->json([
            'status'        => true,
            'success'       => true,
            'current_level' => $currentNum,
            'privileges'    => $currentLevelData['privileges'] ?? [],
        ]);
    }

    /**
     * GET /api/svip/points — Monthly Points Summary + Point Earn Transactions
     */
    public function points(Request $request)
    {
        $user = $request->user();
        $overview = $this->svipService->getOverview($user);
        $transactions = SvipPointTransaction::where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->limit(40)
            ->get();

        return response()->json([
            'status'           => true,
            'success'          => true,
            'monthly_progress' => $overview['monthly_progress'],
            'transactions'     => $transactions,
        ]);
    }

    /**
     * GET /api/svip/history — Upgrade & Renewal History
     */
    public function history(Request $request)
    {
        $history = SvipUpgradeHistory::where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->limit(40)
            ->get();

        return response()->json([
            'status'  => true,
            'success' => true,
            'history' => $history,
        ]);
    }

    /**
     * POST /api/svip/upgrade — Upgrade Membership to target SVIP Level
     */
    public function upgrade(Request $request)
    {
        $validated = $request->validate([
            'level_id' => 'required|integer',
            'mode'     => 'nullable|in:auto,points,diamonds',
        ]);

        // Accept either DB id or level_number (1..8)
        $lvl = SvipLevel::where('id', $validated['level_id'])
            ->orWhere('level_number', $validated['level_id'])
            ->firstOrFail();

        $res = $this->svipService->upgradeMembership($request->user(), $lvl->id, $validated['mode'] ?? 'auto');

        return response()->json([
            'status'     => true,
            'success'    => true,
            'message'    => "Congratulations! Upgraded to {$lvl->name}!",
            'upgrade'    => $res,
            'overview'   => $this->svipService->getOverview($request->user()),
        ]);
    }

    /**
     * POST /api/svip/renew — Renew Current SVIP Membership
     */
    public function renew(Request $request)
    {
        $res = $this->svipService->renewMembership($request->user());

        return response()->json([
            'status'   => true,
            'success'  => true,
            'message'  => 'SVIP Membership renewed successfully!',
            'renewal'  => $res,
            'overview' => $this->svipService->getOverview($request->user()),
        ]);
    }

    // Legacy endpoints kept for full backward compatibility
    public function packages()
    {
        $packages = SvipPackage::where('status', true)->orderBy('svip_level')->orderBy('sort_order')->get();
        return response()->json(['status' => true, 'success' => true, 'packages' => $packages]);
    }

    public function purchase(Request $request)
    {
        $validated = $request->validate(['package_id' => 'required|integer|exists:svip_packages,id']);
        $result = $this->leaderboardService->purchaseSvipPackage($request->user(), (int) $validated['package_id']);
        return response()->json([
            'status'          => true,
            'success'         => true,
            'message'         => 'SVIP Membership activated successfully!',
            'membership'      => $result['membership'],
            'points_awarded'  => $result['points_awarded'],
            'remaining_coins' => $result['remaining_coins'],
        ]);
    }

    public function myMembership(Request $request)
    {
        $user = $request->user();
        $overview = $this->svipService->getOverview($user);
        $active = SvipMembership::with('package')
            ->where('user_id', $user->id)
            ->where('membership_status', 'active')
            ->where('expire_at', '>', now())
            ->orderByDesc('svip_level')
            ->first();

        return response()->json([
            'status'         => true,
            'success'        => true,
            'is_active'      => $overview['is_active'] || (bool) $active,
            'svip_level'     => max($overview['current_level_number'], $active?->svip_level ?? 0),
            'days_remaining' => $overview['days_remaining'],
            'overview'       => $overview,
            'membership'     => $active,
        ]);
    }

    public function benefits(Request $request)
    {
        return $this->privileges($request);
    }

    /**
     * GET /api/svip/banners — Active SVIP Event Slider Banners
     */
    public function banners()
    {
        return response()->json([
            'status'  => true,
            'success' => true,
            'banners' => $this->svipService->getActiveBanners(),
        ]);
    }

    /**
     * GET /api/svip/shop — SVIP Points Shop items & available points
     */
    public function shop(Request $request)
    {
        $user = auth('sanctum')->user() ?: $request->user();
        $category = $request->query('category');
        return response()->json($this->svipService->getShopData($user, $category));
    }

    /**
     * POST /api/svip/shop/redeem — Buy/Redeem an item with Coins (default) or SVIP Points
     */
    public function redeemShopItem(Request $request)
    {
        $validated = $request->validate([
            'item_id' => 'required|integer|exists:svip_shop_items,id',
            'mode'    => 'nullable|string|in:coins,points',
        ]);

        $mode = $validated['mode'] ?? 'coins';
        $res = $this->svipService->redeemShopItem($request->user(), (int) $validated['item_id'], $mode);

        return response()->json([
            'status'           => true,
            'success'          => true,
            'message'          => 'Purchased and added to your Gallery! You can now use it on your profile or gift it.',
            'redemption'       => $res['redemption'],
            'available_points' => $res['available_points'],
            'remaining_coins'  => $res['remaining_coins'],
        ]);
    }

    /**
     * GET /api/svip/shop/redemptions — User's Points Shop redemption history
     */
    public function shopRedemptions(Request $request)
    {
        $data = $this->svipService->getShopData($request->user());
        return response()->json([
            'status'           => true,
            'success'          => true,
            'user_coins'       => $data['user_coins'] ?? 0,
            'available_points' => $data['available_points'],
            'redemptions'      => $data['redemptions'],
        ]);
    }

    /**
     * GET /api/svip/gallery — Owned SVIP & Shop items for user's Profile Gallery
     */
    public function gallery(Request $request)
    {
        return response()->json([
            'status'  => true,
            'success' => true,
            'items'   => $this->svipService->getGalleryItems($request->user()),
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    /**
     * POST /api/svip/gallery/{id}/equip — Equip or unequip an owned Gallery item on Profile
     */
    public function equipGalleryItem(Request $request, int $id)
    {
        $item = $this->svipService->equipGalleryItem($request->user(), $id);
        return response()->json([
            'status'      => true,
            'success'     => true,
            'is_equipped' => (bool) $item->is_equipped,
            'message'     => $item->is_equipped
                ? 'Equipped on your profile!'
                : 'Removed from active profile display.',
        ]);
    }

    /**
     * POST /api/svip/gallery/{id}/gift — Gift an owned Gallery item to another user
     */
    public function giftGalleryItem(Request $request, int $id)
    {
        $validated = $request->validate([
            'recipient_id' => 'required|string|max:64',
        ]);

        $res = $this->svipService->giftGalleryItem($request->user(), $id, $validated['recipient_id']);
        return response()->json([
            'status'         => true,
            'success'        => true,
            'recipient_name' => $res['recipient_name'],
            'message'        => "Gifted successfully to {$res['recipient_name']}!",
        ]);
    }
}
