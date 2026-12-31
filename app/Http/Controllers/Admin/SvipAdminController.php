<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SvipAsset;
use App\Models\SvipBanner;
use App\Models\SvipLevel;
use App\Models\SvipLevelPrivilege;
use App\Models\SvipMembershipLog;
use App\Models\SvipMonthlyPoint;
use App\Models\SvipPointRedemption;
use App\Models\SvipPointTransaction;
use App\Models\SvipPrivilege;
use App\Models\SvipSetting;
use App\Models\SvipShopItem;
use App\Models\SvipUpgradeHistory;
use App\Models\User;
use App\Models\UserSvipMembership;
use App\Services\SvipMembershipService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SvipAdminController extends Controller
{
    public function __construct(private readonly SvipMembershipService $svipService)
    {
    }

    public function index(Request $request)
    {
        $tab = $request->query('tab', 'levels');
        $levels = SvipLevel::with(['levelPrivileges.privilege', 'assets'])->orderBy('level_number')->get();
        $privileges = SvipPrivilege::orderBy('category')->orderBy('sort_order')->get();
        $settings = SvipSetting::pluck('value', 'key')->toArray();
        $members = UserSvipMembership::with(['user', 'level'])->orderByDesc('updated_at')->limit(60)->get();
        $upgradeHistory = SvipUpgradeHistory::with('user')->orderByDesc('created_at')->limit(60)->get();
        $pointTx = SvipPointTransaction::orderByDesc('created_at')->limit(60)->get();
        $assets = SvipAsset::orderBy('svip_level_id')->orderByDesc('id')->get();
        $banners = SvipBanner::orderBy('sort_order')->orderByDesc('id')->get();
        $shopItems = SvipShopItem::orderBy('sort_order')->orderByDesc('id')->get();
        $redemptions = SvipPointRedemption::with(['user', 'shopItem'])->orderByDesc('created_at')->limit(80)->get();
        $users = User::orderBy('name')->limit(100)->get(['id', 'name', 'display_name', 'email']);

        $previewLevelNum = (int) $request->query('preview_level', $levels->where('level_number', '>', 0)->first()?->level_number ?? 1);
        $previewLevel = $levels->firstWhere('level_number', $previewLevelNum) ?? $levels->first();

        return view('admin.svip.index', compact(
            'tab',
            'levels',
            'privileges',
            'settings',
            'members',
            'upgradeHistory',
            'pointTx',
            'assets',
            'banners',
            'shopItems',
            'redemptions',
            'users',
            'previewLevel'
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
            'color_hex'       => ($validated['color_hex'] ?? null) ?: '#F59E0B',
            'badge_icon'      => $badgePath,
            'required_points' => $validated['required_points'],
            'monthly_target'  => $validated['monthly_target'],
            'price_diamonds'  => $validated['price_diamonds'],
            'duration_days'   => $validated['duration_days'],
            'upgrade_enabled' => $validated['level_number'] > 0,
            'display_order'   => $validated['level_number'],
            'status'          => true,
        ]);

        // Auto-attach all master privileges so the new SVIP level immediately shows privileges in the app
        foreach (SvipPrivilege::where('status', true)->get() as $priv) {
            SvipLevelPrivilege::updateOrCreate(
                ['svip_level_id' => $lvl->id, 'privilege_id' => $priv->id],
                [
                    'is_enabled'      => $lvl->level_number >= 1,
                    'privilege_value' => $lvl->level_number >= 1 ? 'Unlocked' : null,
                ]
            );
        }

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
            'color_hex'       => ($validated['color_hex'] ?? null) ?: $lvl->color_hex,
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

    public function destroyLevel(int $id)
    {
        $lvl = SvipLevel::findOrFail($id);
        if ((int) $lvl->level_number === 0) {
            return back()->withErrors(['level' => 'Cannot delete base SVIP0 level.']);
        }
        $name = $lvl->name;
        $lvl->delete();
        return back()->with('success', "{$name} deleted successfully.");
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

    public function updateAsset(Request $request, int $id)
    {
        $asset = SvipAsset::findOrFail($id);
        $validated = $request->validate([
            'svip_level_id' => 'required|integer|exists:svip_levels,id',
            'asset_type'    => 'required|in:badge,frame,nameplate,entry_effect,entry_banner,chat_bubble,profile_card',
            'title'         => 'required|string|max:80',
            'asset_file'    => 'nullable|file|max:51200',
        ]);

        $updates = [
            'svip_level_id' => (int) $validated['svip_level_id'],
            'asset_type'    => $validated['asset_type'],
            'title'         => $validated['title'],
            'status'        => $request->boolean('status', true),
        ];

        if ($request->hasFile('asset_file')) {
            $dir = public_path('uploads/svip_assets');
            if (!is_dir($dir)) mkdir($dir, 0775, true);
            $file = $request->file('asset_file');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
            $fname = $validated['asset_type'] . '_' . time() . '_' . rand(100, 999) . '.' . $ext;
            $file->move($dir, $fname);
            $updates['asset_url'] = "uploads/svip_assets/{$fname}";
        }

        $asset->update($updates);

        return back()->with('success', "SVIP Asset '{$asset->title}' updated!");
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
        $request->validate([
            'hero_card_bg_file'        => 'nullable|file|mimes:png,svg,webp,jpg,jpeg,gif|max:20480',
            'points_shop_card_bg_file' => 'nullable|file|mimes:png,svg,webp,jpg,jpeg,gif|max:20480',
            'page_bg_file'             => 'nullable|file|mimes:png,svg,webp,jpg,jpeg,gif|max:20480',
        ]);

        $keys = ['diamonds_per_point', 'eligible_activity', 'monthly_reset_day', 'default_duration_days', 'retention_mode'];
        foreach ($keys as $k) {
            if ($request->has($k)) {
                SvipSetting::setVal($k, $request->input($k));
            }
        }

        $bgFields = [
            'hero_card_bg'        => ['file' => 'hero_card_bg_file', 'remove' => 'remove_hero_card_bg'],
            'points_shop_card_bg' => ['file' => 'points_shop_card_bg_file', 'remove' => 'remove_points_shop_card_bg'],
            'page_bg'             => ['file' => 'page_bg_file', 'remove' => 'remove_page_bg'],
        ];

        foreach ($bgFields as $settingKey => $cfg) {
            if ($request->boolean($cfg['remove'])) {
                SvipSetting::setVal($settingKey, null);
            } elseif ($request->hasFile($cfg['file'])) {
                [$relPath] = $this->saveUploadedMedia($request->file($cfg['file']), 'uploads/svip_backgrounds', $settingKey);
                SvipSetting::setVal($settingKey, $relPath);
            }
        }

        return back()->with('success', 'SVIP Backgrounds & Global Settings saved!');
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

    // ─── Event Slider Banners CRUD ───────────────────────────────────────────

    public function storeBanner(Request $request)
    {
        $validated = $request->validate([
            'title'       => 'nullable|string|max:120',
            'subtitle'    => 'nullable|string|max:200',
            'button_text' => 'nullable|string|max:48',
            'action_url'  => 'nullable|string|max:255',
            'sort_order'  => 'nullable|integer|min:0',
            'media_file'  => 'required|file|mimes:png,svg,webp,jpg,jpeg,gif,mp4,webm,mov,m4v|max:51200',
        ]);

        [$mediaUrl, $mediaType] = $this->saveUploadedMedia($request->file('media_file'), 'uploads/svip_banners', 'banner');

        SvipBanner::create([
            'title'       => ($validated['title'] ?? null) ?: ('Banner #' . (SvipBanner::count() + 1)),
            'subtitle'    => $validated['subtitle'] ?? null,
            'button_text' => ($validated['button_text'] ?? null) ?: 'Go Complete',
            'action_url'  => ($validated['action_url'] ?? null) ?: 'svip_points_shop',
            'media_url'   => $mediaUrl,
            'media_type'  => $mediaType,
            'sort_order'  => (int) ($validated['sort_order'] ?? 0),
            'status'      => $request->boolean('status', true),
        ]);

        return back()->with('success', 'SVIP Slider Banner uploaded successfully!');
    }

    public function updateBanner(Request $request, int $id)
    {
        $banner = SvipBanner::findOrFail($id);
        $validated = $request->validate([
            'title'       => 'nullable|string|max:120',
            'subtitle'    => 'nullable|string|max:200',
            'button_text' => 'nullable|string|max:48',
            'action_url'  => 'nullable|string|max:255',
            'sort_order'  => 'nullable|integer|min:0',
            'media_file'  => 'nullable|file|mimes:png,svg,webp,jpg,jpeg,gif,mp4,webm,mov,m4v|max:51200',
        ]);

        $updates = [
            'title'       => ($validated['title'] ?? null) ?: $banner->title,
            'subtitle'    => $validated['subtitle'] ?? $banner->subtitle,
            'button_text' => ($validated['button_text'] ?? null) ?: ($banner->button_text ?: 'Go Complete'),
            'action_url'  => ($validated['action_url'] ?? null) ?: 'svip_points_shop',
            'sort_order'  => (int) ($validated['sort_order'] ?? $banner->sort_order),
            'status'      => $request->boolean('status'),
        ];

        if ($request->hasFile('media_file')) {
            [$updates['media_url'], $updates['media_type']] = $this->saveUploadedMedia($request->file('media_file'), 'uploads/svip_banners', 'banner');
        }

        $banner->update($updates);

        return back()->with('success', 'SVIP Slider Banner updated.');
    }

    public function destroyBanner(int $id)
    {
        SvipBanner::findOrFail($id)->delete();
        return back()->with('success', 'SVIP Slider Banner deleted.');
    }

    // ─── SVIP Points Shop CRUD & Redemptions ─────────────────────────────────

    public function storeShopItem(Request $request)
    {
        $validated = $request->validate([
            'title'          => 'required|string|max:120',
            'subtitle'       => 'nullable|string|max:120',
            'category'       => 'required|in:props,gifts,privileges',
            'points_cost'    => 'required|integer|min:1',
            'min_svip_level' => 'nullable|integer|min:0|max:50',
            'delivery_type'  => 'required|in:manual_service,instant_unlock',
            'stock'          => 'nullable|integer|min:0',
            'sort_order'     => 'nullable|integer|min:0',
            'media_file'     => 'nullable|file|mimes:png,svg,webp,jpg,jpeg,gif,mp4,webm,mov,m4v|max:51200',
        ]);

        $mediaUrl = null;
        $mediaType = 'image';
        if ($request->hasFile('media_file')) {
            [$mediaUrl, $mediaType] = $this->saveUploadedMedia($request->file('media_file'), 'uploads/svip_shop', 'shop');
        }

        SvipShopItem::create([
            'title'          => $validated['title'],
            'subtitle'       => ($validated['subtitle'] ?? null) ?: ($validated['delivery_type'] === 'manual_service' ? 'Manual service' : 'Instant unlock'),
            'category'       => $validated['category'],
            'media_url'      => $mediaUrl,
            'media_type'     => $mediaType,
            'points_cost'    => (int) $validated['points_cost'],
            'min_svip_level' => (int) ($validated['min_svip_level'] ?? 0),
            'delivery_type'  => $validated['delivery_type'],
            'stock'          => $request->filled('stock') ? (int) $validated['stock'] : null,
            'sort_order'     => (int) ($validated['sort_order'] ?? 0),
            'status'         => $request->boolean('status', true),
        ]);

        return back()->with('success', "Added '{$validated['title']}' to SVIP Points Shop!");
    }

    public function updateShopItem(Request $request, int $id)
    {
        $item = SvipShopItem::findOrFail($id);
        $validated = $request->validate([
            'title'          => 'required|string|max:120',
            'subtitle'       => 'nullable|string|max:120',
            'category'       => 'required|in:props,gifts,privileges',
            'points_cost'    => 'required|integer|min:1',
            'min_svip_level' => 'nullable|integer|min:0|max:50',
            'delivery_type'  => 'required|in:manual_service,instant_unlock',
            'stock'          => 'nullable|integer|min:0',
            'sort_order'     => 'nullable|integer|min:0',
            'media_file'     => 'nullable|file|mimes:png,svg,webp,jpg,jpeg,gif,mp4,webm,mov,m4v|max:51200',
        ]);

        $updates = [
            'title'          => $validated['title'],
            'subtitle'       => ($validated['subtitle'] ?? null) ?: ($validated['delivery_type'] === 'manual_service' ? 'Manual service' : 'Instant unlock'),
            'category'       => $validated['category'],
            'points_cost'    => (int) $validated['points_cost'],
            'min_svip_level' => (int) ($validated['min_svip_level'] ?? 0),
            'delivery_type'  => $validated['delivery_type'],
            'stock'          => $request->filled('stock') ? (int) $validated['stock'] : null,
            'sort_order'     => (int) ($validated['sort_order'] ?? 0),
            'status'         => $request->boolean('status'),
        ];

        if ($request->hasFile('media_file')) {
            [$updates['media_url'], $updates['media_type']] = $this->saveUploadedMedia($request->file('media_file'), 'uploads/svip_shop', 'shop');
        }

        $item->update($updates);

        return back()->with('success', "Updated '{$item->title}' in SVIP Points Shop.");
    }

    public function destroyShopItem(int $id)
    {
        SvipShopItem::findOrFail($id)->delete();
        return back()->with('success', 'SVIP Points Shop item deleted.');
    }

    public function updateRedemptionStatus(Request $request, int $id)
    {
        $validated = $request->validate([
            'status'     => 'required|in:fulfilled,rejected',
            'admin_note' => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($id, $validated) {
            $redemption = SvipPointRedemption::lockForUpdate()->findOrFail($id);
            if ($redemption->status !== 'pending') {
                return;
            }

            $redemption->status = $validated['status'];
            $redemption->admin_note = $validated['admin_note'] ?? null;
            if ($validated['status'] === 'fulfilled') {
                $redemption->fulfilled_at = now();
            } else {
                // Refund points back to user's monthly balance
                $month = $redemption->redemption_month ?: $this->svipService->currentMonth();
                $monthly = SvipMonthlyPoint::where('user_id', $redemption->user_id)
                    ->where('month', $month)
                    ->lockForUpdate()
                    ->first();
                if ($monthly) {
                    $monthly->spent_points = max(0, (int) $monthly->spent_points - (int) $redemption->points_spent);
                    $monthly->save();
                }
            }
            $redemption->save();
        });

        return back()->with('success', 'Redemption status updated.');
    }

    private function saveUploadedMedia($file, string $subDir, string $prefix): array
    {
        $dir = public_path($subDir);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
        $fname = $prefix . '_' . time() . '_' . rand(100, 999) . '.' . $ext;
        $file->move($dir, $fname);
        $relPath = trim($subDir, '/') . '/' . $fname;
        $mediaType = in_array($ext, ['mp4', 'webm', 'mov', 'm4v'], true) ? 'video' : 'image';
        return [$relPath, $mediaType];
    }
}
