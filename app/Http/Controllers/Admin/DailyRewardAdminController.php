<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DailyReward;
use App\Models\UserDailyClaim;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class DailyRewardAdminController extends Controller
{
    /**
     * Ensure default 7 daily rewards exist.
     */
    protected function ensureDefaultRewards()
    {
        if (DailyReward::count() === 0) {
            for ($i = 1; $i <= 7; $i++) {
                DailyReward::create([
                    'day_number'   => $i,
                    'reward_coins' => ($i === 7 ? 100 : 50),
                    'is_active'    => true,
                    'icon_image'   => null,
                ]);
            }
        }
    }

    /**
     * Display Daily Check-in Rewards Management.
     */
    public function index(Request $request)
    {
        $this->ensureDefaultRewards();
        $rewards = DailyReward::orderBy('day_number')->get();

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json(['status' => true, 'data' => $rewards]);
        }

        $totalClaims = UserDailyClaim::count();
        $todayClaims = UserDailyClaim::whereDate('claimed_at', today())->count();
        $totalCoinsDistributed = UserDailyClaim::sum('coins_awarded');
        $recentClaims = UserDailyClaim::with('user')->latest('claimed_at')->limit(15)->get();
        $isGlobalEnabled = filter_var(\App\Models\AppSetting::get('daily_rewards_enabled', '1'), FILTER_VALIDATE_BOOLEAN);

        return view('admin.daily-rewards.index', compact(
            'rewards',
            'totalClaims',
            'todayClaims',
            'totalCoinsDistributed',
            'recentClaims',
            'isGlobalEnabled'
        ));
    }

    /**
     * Create a new Daily Claim Reward Day.
     */
    public function store(Request $request)
    {
        $request->validate([
            'day_number'   => 'required|integer|min:1|max:365|unique:daily_rewards,day_number',
            'reward_coins' => 'required|integer|min:1',
            'is_active'    => 'nullable|boolean',
            'image'        => 'nullable|file|max:51200',
        ]);

        $iconPath = null;
        if ($request->hasFile('image')) {
            $path = public_path('uploads/claim');
            if (!File::isDirectory($path)) {
                File::makeDirectory($path, 0777, true, true);
            }
            $image = $request->file('image');
            $imageName = 'day_' . $request->day_number . '_' . time() . '.' . $image->getClientOriginalExtension();
            $image->move($path, $imageName);
            $iconPath = 'uploads/claim/' . $imageName;
        }

        $reward = DailyReward::create([
            'day_number'   => (int) $request->day_number,
            'reward_coins' => (int) $request->reward_coins,
            'is_active'    => $request->boolean('is_active', true),
            'icon_image'   => $iconPath,
        ]);

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json(['status' => true, 'message' => "Day {$reward->day_number} created!", 'data' => $reward]);
        }

        return redirect()->route('admin.daily-rewards.index')->with('success', "Day {$reward->day_number} reward created successfully!");
    }

    /**
     * Update Reward Day config (Coins, image upload, active status).
     */
    public function update(Request $request, $id)
    {
        $reward = DailyReward::findOrFail($id);

        $request->validate([
            'day_number'   => 'nullable|integer|min:1|max:365|unique:daily_rewards,day_number,' . $reward->id,
            'reward_coins' => 'nullable|integer|min:1',
            'is_active'    => 'nullable|boolean',
            'image'        => 'nullable|file|max:51200',
        ]);

        if ($request->hasFile('image')) {
            $path = public_path('uploads/claim');
            if (!File::isDirectory($path)) {
                File::makeDirectory($path, 0777, true, true);
            }

            // Remove old uploaded image if exists
            if ($reward->icon_image && File::exists(public_path($reward->icon_image))) {
                try {
                    File::delete(public_path($reward->icon_image));
                } catch (\Throwable $e) {}
            }

            $image = $request->file('image');
            $imageName = 'day_' . $reward->day_number . '_' . time() . '.' . $image->getClientOriginalExtension();
            $image->move($path, $imageName);

            $reward->icon_image = 'uploads/claim/' . $imageName;
        }

        if ($request->filled('day_number')) {
            $reward->day_number = (int) $request->day_number;
        }

        if ($request->filled('reward_coins')) {
            $reward->reward_coins = (int) $request->reward_coins;
        }

        $reward->is_active = $request->boolean('is_active');

        $reward->save();
        \App\Services\LiveSyncService::bump(['daily_rewards', 'rewards', 'global']);

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'status'  => true,
                'message' => "Day {$reward->day_number} updated successfully!",
                'data'    => $reward,
            ]);
        }

        return redirect()->route('admin.daily-rewards.index')->with('success', "Day {$reward->day_number} reward configuration updated successfully!");
    }

    /**
     * Delete a Daily Claim Reward Day.
     */
    public function destroy(Request $request, $id)
    {
        $reward = DailyReward::findOrFail($id);
        $dayNum = $reward->day_number;

        if ($reward->icon_image && File::exists(public_path($reward->icon_image))) {
            try {
                File::delete(public_path($reward->icon_image));
            } catch (\Throwable $e) {}
        }

        $reward->delete();

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json(['status' => true, 'message' => "Day {$dayNum} deleted!"]);
        }

        return redirect()->route('admin.daily-rewards.index')->with('success', "Day {$dayNum} reward deleted successfully!");
    }

    /**
     * Toggle Active status of a day.
     */
    public function toggleStatus($id)
    {
        $reward = DailyReward::findOrFail($id);
        $reward->is_active = !$reward->is_active;
        $reward->save();
        \App\Services\LiveSyncService::bump(['daily_rewards', 'rewards', 'global']);

        return redirect()->route('admin.daily-rewards.index')->with('success', "Day {$reward->day_number} status updated & synced live.");
    }

    /**
     * Global Enable/Disable Daily Claim Rewards in the Flutter App.
     */
    public function toggleGlobal()
    {
        $current = filter_var(\App\Models\AppSetting::get('daily_rewards_enabled', '1'), FILTER_VALIDATE_BOOLEAN);
        $next = !$current;
        \App\Models\AppSetting::set('daily_rewards_enabled', $next ? '1' : '0', 'rewards');
        \App\Services\LiveSyncService::bump(['daily_rewards', 'rewards', 'global']);

        return redirect()->route('admin.daily-rewards.index')->with('success', 'Daily Claim Rewards is now ' . ($next ? 'ACTIVE in App' : 'INACTIVE (Hidden from App)') . ' (synced live).');
    }
}
