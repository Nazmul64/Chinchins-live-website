<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SvipMembership;
use App\Models\SvipPackage;
use App\Services\LeaderboardService;
use Illuminate\Http\Request;

class SvipApiController extends Controller
{
    public function __construct(private readonly LeaderboardService $leaderboardService)
    {
    }

    /**
     * GET /api/svip/packages
     */
    public function packages()
    {
        $packages = SvipPackage::where('status', true)
            ->orderBy('svip_level')
            ->orderBy('sort_order')
            ->get();

        return response()->json([
            'status'   => true,
            'success'  => true,
            'packages' => $packages,
        ]);
    }

    /**
     * POST /api/svip/purchase
     */
    public function purchase(Request $request)
    {
        $validated = $request->validate([
            'package_id' => 'required|integer|exists:svip_packages,id',
        ]);

        $user = $request->user();
        $result = $this->leaderboardService->purchaseSvipPackage($user, (int) $validated['package_id']);

        return response()->json([
            'status'          => true,
            'success'         => true,
            'message'         => 'SVIP Membership activated successfully!',
            'membership'      => $result['membership'],
            'points_awarded'  => $result['points_awarded'],
            'remaining_coins' => $result['remaining_coins'],
        ]);
    }

    /**
     * GET /api/svip/my-membership
     */
    public function myMembership(Request $request)
    {
        $user = $request->user();
        $active = SvipMembership::with('package')
            ->where('user_id', $user->id)
            ->where('membership_status', 'active')
            ->where('expire_at', '>', now())
            ->orderByDesc('svip_level')
            ->first();

        $history = SvipMembership::with('package')
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->limit(20)
            ->get();

        return response()->json([
            'status'         => true,
            'success'        => true,
            'is_active'      => (bool) $active,
            'svip_level'     => $active?->svip_level ?? 0,
            'membership'     => $active,
            'days_remaining' => $active ? max(0, (int) now()->diffInDays($active->expire_at, false)) : 0,
            'history'        => $history,
        ]);
    }

    /**
     * GET /api/svip/benefits
     */
    public function benefits(Request $request)
    {
        $user = $request->user();
        $active = SvipMembership::with('package')
            ->where('user_id', $user->id)
            ->where('membership_status', 'active')
            ->where('expire_at', '>', now())
            ->orderByDesc('svip_level')
            ->first();

        $allPackages = SvipPackage::where('status', true)
            ->orderBy('svip_level')
            ->get(['id', 'name', 'svip_level', 'svip_points', 'price', 'duration_days', 'nickname_color', 'benefits']);

        return response()->json([
            'status'          => true,
            'success'         => true,
            'current_level'   => $active?->svip_level ?? 0,
            'active_benefits' => $active?->package?->benefits ?? [],
            'tiers'           => $allPackages,
        ]);
    }
}
