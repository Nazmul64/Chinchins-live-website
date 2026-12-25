<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SvipAsset;
use App\Models\SvipLevel;
use App\Models\SvipLevelPrivilege;
use App\Models\SvipMembershipLog;
use App\Models\SvipPointTransaction;
use App\Models\SvipPrivilege;
use App\Models\SvipSetting;
use App\Models\SvipUpgradeHistory;
use App\Models\User;
use App\Models\UserSvipMembership;
use App\Services\SvipMembershipService;
use Illuminate\Http\Request;

class SvipAdminController extends Controller
{
    public function __construct(private readonly SvipMembershipService $svipService)
    {
    }

    public function index(Request $request)
    {
        $tab = $request->query('tab', 'levels');
        $levels = SvipLevel::with('levelPrivileges.privilege')->orderBy('level_number')->get();
        $privileges = SvipPrivilege::orderBy('category')->orderBy('sort_order')->get();
        $settings = SvipSetting::pluck('value', 'key')->toArray();
        $members = UserSvipMembership::with(['user', 'level'])->orderByDesc('updated_at')->limit(60)->get();
        $upgradeHistory = SvipUpgradeHistory::with('user')->orderByDesc('created_at')->limit(60)->get();
        $pointTx = SvipPointTransaction::orderByDesc('created_at')->limit(60)->get();
        $assets = SvipAsset::orderBy('svip_level_id')->orderByDesc('id')->get();
        $users = User::orderBy('name')->limit(100)->get(['id', 'name', 'display_name', 'email']);

        return view('admin.svip.index', compact(
            'tab',
            'levels',
            'privileges',
            'settings',
            'members',
            'upgradeHistory',
            'pointTx',
            'assets',
            'users'
        ));
    }

    public function storeLevel(Request $request)
    {
        $validated = $request->validate([
            'level_number'    => 'required|integer|min:0|max:50|unique:svip_levels,level_number',
            'name'            => 'required|string|max:64',
            'tier_label'      => 'required|string|max:64',
            'color_hex'       => 'nullable|string|max:32',
            'required_points' => 'required|integer|min:0',
            'monthly_target'  => 'required|integer|min:0',
            'price_diamonds'  => 'required|integer|min:0',
            'duration_days'   => 'required|integer|min:0',
            'badge_file'      => 'nullable|file|mimes:png,svg,webp,jpg,jpeg,gif,webm,mp4,mov|max:20480',
        ]);

        $badgePath = null;
        if ($request->hasFile('badge_file')) {
            $dir = public_path('uploads/svip_badges');
            if (!is_dir($dir)) mkdir($dir, 0775, true);
            $file = $request->file('badge_file');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
            $fname = 'svip_' . $validated['level_number'] . '_' . time() . '.' . $ext;
            $file->move($dir, $fname);
            $badgePath = "uploads/svip_badges/{$fname}";
        }

        $lvl = SvipLevel::create([
            'level_number'    => $validated['level_number'],
            'name'            => $validated['name'],
            'tier_label'      => $validated['tier_label'],
            'color_hex'       => $validated['color_hex'] ?: '#F59E0B',
            'badge_icon'      => $badgePath,
            'required_points' => $validated['required_points'],
            'monthly_target'  => $validated['monthly_target'],
            'price_diamonds'  => $validated['price_diamonds'],
            'duration_days'   => $validated['duration_days'],
            'upgrade_enabled' => $validated['level_number'] > 0,
            'display_order'   => $validated['level_number'],
            'status'          => true,
        ]);

        return back()->with('success', "Created {$lvl->name} successfully!");
    }

    public function updateLevel(Request $request, int $id)
    {
        $lvl = SvipLevel::findOrFail($id);
        $validated = $request->validate([
            'name'            => 'required|string|max:64',
            'tier_label'      => 'required|string|max:64',
            'color_hex'       => 'nullable|string|max:32',
            'required_points' => 'required|integer|min:0',
            'monthly_target'  => 'required|integer|min:0',
            'price_diamonds'  => 'required|integer|min:0',
            'duration_days'   => 'required|integer|min:0',
            'badge_file'      => 'nullable|file|mimes:png,svg,webp,jpg,jpeg,gif,webm,mp4,mov|max:20480',
        ]);

        $updates = [
            'name'            => $validated['name'],
            'tier_label'      => $validated['tier_label'],
            'color_hex'       => $validated['color_hex'] ?: $lvl->color_hex,
            'required_points' => $validated['required_points'],
            'monthly_target'  => $validated['monthly_target'],
            'price_diamonds'  => $validated['price_diamonds'],
            'duration_days'   => $validated['duration_days'],
            'upgrade_enabled' => $request->boolean('upgrade_enabled'),
            'status'          => $request->boolean('status'),
        ];

        if ($request->hasFile('badge_file')) {
            $dir = public_path('uploads/svip_badges');
            if (!is_dir($dir)) mkdir($dir, 0775, true);
            $file = $request->file('badge_file');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
            $fname = 'svip_' . $lvl->level_number . '_' . time() . '.' . $ext;
            $file->move($dir, $fname);
            $updates['badge_icon'] = "uploads/svip_badges/{$fname}";
        }

        $lvl->update($updates);

        return back()->with('success', "{$lvl->name} updated successfully.");
    }

    public function storeAsset(Request $request)
    {
        $validated = $request->validate([
            'svip_level_id' => 'required|string',
            'asset_type'    => 'required|in:badge,frame,nameplate,entry_effect,entry_banner,chat_bubble,profile_card',
            'title'         => 'required|string|max:80',
            'asset_file'    => 'required|file|max:30720',
        ]);

        $dir = public_path('uploads/svip_assets');
        if (!is_dir($dir)) mkdir($dir, 0775, true);
        $file = $request->file('asset_file');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
        $fname = $validated['asset_type'] . '_' . time() . '_' . rand(100, 999) . '.' . $ext;
        $file->move($dir, $fname);
        $relPath = "uploads/svip_assets/{$fname}";

        if ($validated['svip_level_id'] === 'all') {
            $levels = SvipLevel::where('level_number', '>=', 1)->get();
            foreach ($levels as $lvl) {
                SvipAsset::updateOrCreate(
                    ['svip_level_id' => $lvl->id, 'asset_type' => $validated['asset_type']],
                    ['title' => $validated['title'], 'asset_url' => $relPath, 'status' => true]
                );
            }
            return back()->with('success', "SVIP Asset '{$validated['title']}' applied to all SVIP levels!");
        }

        $lvlId = (int) $validated['svip_level_id'];
        SvipAsset::updateOrCreate(
            ['svip_level_id' => $lvlId, 'asset_type' => $validated['asset_type']],
            ['title' => $validated['title'], 'asset_url' => $relPath, 'status' => true]
        );

        return back()->with('success', "SVIP Asset '{$validated['title']}' uploaded and synced live!");
    }

    public function destroyAsset(int $id)
    {
        SvipAsset::findOrFail($id)->delete();
        return back()->with('success', 'SVIP Asset deleted.');
    }

    public function updatePrivilegeMatrix(Request $request)
    {
        $levelId = (int) $request->input('svip_level_id');
        $enabledIds = array_map('intval', (array) $request->input('enabled_privileges', []));
        $values = (array) $request->input('privilege_values', []);

        $allPrivileges = SvipPrivilege::all();
        foreach ($allPrivileges as $priv) {
            $isOn = in_array($priv->id, $enabledIds, true);
            SvipLevelPrivilege::updateOrCreate(
                ['svip_level_id' => $levelId, 'privilege_id' => $priv->id],
                [
                    'is_enabled'      => $isOn,
                    'privilege_value' => $values[$priv->id] ?? ($isOn ? 'Unlocked' : null),
                ]
            );
        }

        return back()->with('success', 'Level privileges matrix saved.');
    }

    public function updateSettings(Request $request)
    {
        $keys = ['diamonds_per_point', 'eligible_activity', 'monthly_reset_day', 'default_duration_days', 'retention_mode'];
        foreach ($keys as $k) {
            if ($request->has($k)) {
                SvipSetting::setVal($k, $request->input($k));
            }
        }
        return back()->with('success', 'Global SVIP Points & Retention settings saved.');
    }

    public function grantMember(Request $request)
    {
        $validated = $request->validate([
            'user_id'       => 'required|integer|exists:users,id',
            'svip_level_id' => 'required|integer|exists:svip_levels,id',
            'bonus_points'  => 'nullable|integer|min:0',
            'duration_days' => 'required|integer|min:1|max:3650',
        ]);

        $lvl = SvipLevel::findOrFail($validated['svip_level_id']);
        $now = now();
        $expiresAt = $now->copy()->addDays((int) $validated['duration_days']);

        UserSvipMembership::updateOrCreate(
            ['user_id' => (int) $validated['user_id']],
            [
                'svip_level_id'  => $lvl->id,
                'current_status' => 'active',
                'activated_at'   => $now,
                'expires_at'     => $expiresAt,
                'renewed_at'     => $now,
            ]
        );

        SvipUpgradeHistory::create([
            'user_id'        => (int) $validated['user_id'],
            'from_level'     => 0,
            'to_level'       => $lvl->level_number,
            'points_used'    => 0,
            'diamonds_spent' => 0,
            'action_type'    => 'admin_grant',
            'created_at'     => $now,
        ]);

        SvipMembershipLog::create([
            'user_id'    => (int) $validated['user_id'],
            'actor_id'   => auth()->id(),
            'event'      => 'admin_granted_svip',
            'details'    => ['level' => $lvl->name, 'duration_days' => $validated['duration_days']],
            'created_at' => $now,
        ]);

        $bonusPts = (int) ($validated['bonus_points'] ?? 0);
        if ($bonusPts > 0) {
            $this->svipService->earnPointsFromDiamonds(
                userId: (int) $validated['user_id'],
                diamondAmount: (float) ($bonusPts * $this->svipService->diamondsPerPoint()),
                sourceType: 'admin_grant',
                referenceId: auth()->id(),
                idempotencyKey: 'admin_svip_grant_' . auth()->id() . '_' . $validated['user_id'] . '_' . time()
            );
        }

        return back()->with('success', "Granted {$lvl->name} to User #{$validated['user_id']}!");
    }
}
