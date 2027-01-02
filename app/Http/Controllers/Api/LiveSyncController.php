<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\LiveSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LiveSyncController extends Controller
{
    /**
     * GET /api/live-sync
     * Ultra-lightweight real-time sync endpoint returning domain version timestamps
     * and the authenticated user's live wallet, level, KYC/verified, lock, and received-gifts state.
     */
    public function poll(Request $request)
    {
        $versions = LiveSyncService::versions();
        $userPayload = null;

        $user = $request->user('sanctum') ?? $request->user();
        if ($user) {
            $user->refresh();

            // Keep active in-app users marked online & recently seen (throttled to 1 DB write per 30s)
            try {
                $pingKey = 'live_sync_presence_' . $user->id;
                if (!\Illuminate\Support\Facades\Cache::has($pingKey)) {
                    \Illuminate\Support\Facades\Cache::put($pingKey, 1, 30);
                    $updateCols = ['is_online' => true, 'updated_at' => now()];
                    if (Schema::hasColumn('users', 'last_seen_at')) {
                        $updateCols['last_seen_at'] = now();
                    }
                    DB::table('users')->where('id', $user->id)->update($updateCols);
                }
            } catch (\Throwable $e) {}

            $beans = 0;
            try {
                if (Schema::hasTable('wallets')) {
                    $wallet = DB::table('wallets')->where('user_id', $user->id)->first();
                    if ($wallet && isset($wallet->beans)) {
                        $beans = (int) $wallet->beans;
                    }
                }
            } catch (\Throwable $e) {
                $beans = 0;
            }

            $kycStatus = 'none';
            try {
                if (Schema::hasTable('kyc_verifications')) {
                    $latestKyc = DB::table('kyc_verifications')
                        ->where('user_id', $user->id)
                        ->orderByDesc('id')
                        ->first();
                    if ($latestKyc && isset($latestKyc->status)) {
                        $kycStatus = strtolower((string) $latestKyc->status);
                    }
                }
            } catch (\Throwable $e) {
                $kycStatus = 'none';
            }

            $giftsReceivedCount = 0;
            $giftsReceivedTotal = (int) ($user->received_coins ?? 0);
            try {
                if (Schema::hasTable('gift_transactions')) {
                    $giftsReceivedCount = (int) DB::table('gift_transactions')
                        ->where('receiver_id', $user->id)
                        ->count();
                } elseif (Schema::hasTable('user_gifts')) {
                    $giftsReceivedCount = (int) DB::table('user_gifts')
                        ->where('receiver_id', $user->id)
                        ->count();
                }
            } catch (\Throwable $e) {
                $giftsReceivedCount = 0;
            }

            $svipLevel = 0;
            $svipLevelName = null;
            $svipDaysRemaining = 0;
            $svipFrameUrl = null;
            $svipBadgeUrl = null;
            try {
                if (Schema::hasTable('user_svip_memberships')) {
                    $activeSvip = DB::table('user_svip_memberships')
                        ->where('user_id', $user->id)
                        ->where('current_status', 'active')
                        ->where(function ($q) {
                            $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                        })
                        ->orderByDesc('id')
                        ->first();
                    if ($activeSvip && isset($activeSvip->svip_level_id)) {
                        $lvl = DB::table('svip_levels')->where('id', $activeSvip->svip_level_id)->first();
                        $svipLevel = (int) ($lvl->level_number ?? 0);
                        $svipLevelName = $lvl->name ?? ($svipLevel > 0 ? "SVIP{$svipLevel}" : null);
                        if (!empty($activeSvip->expires_at)) {
                            $svipDaysRemaining = max(1, (int) now()->diffInDays(\Carbon\Carbon::parse($activeSvip->expires_at), false));
                        }

                        $origin = rtrim(request()->getSchemeAndHttpHost(), '/');
                        $resolveUrl = function (?string $raw) use ($origin): ?string {
                            if (empty($raw)) return null;
                            $c = str_replace('\\', '/', trim($raw));
                            if (str_starts_with($c, 'http://') || str_starts_with($c, 'https://')) return $c;
                            return $origin . '/' . ltrim($c, '/');
                        };

                        $svipBadgeUrl = $resolveUrl($lvl->badge_icon ?? null);

                        // Priority 1: User-equipped Gallery / SVIP Shop item (user chose which frame to display!)
                        if (Schema::hasTable('svip_point_redemptions')) {
                            $equipped = DB::table('svip_point_redemptions')
                                ->where('user_id', $user->id)
                                ->where('is_equipped', true)
                                ->orderByDesc('updated_at')
                                ->first();
                            if ($equipped && !empty($equipped->media_url)) {
                                $svipFrameUrl = $resolveUrl($equipped->media_url);
                            }
                        }

                        // Priority 2: SVIP Level uploaded badge_icon (when it's a video/custom uploaded frame)
                        if (!$svipFrameUrl && !empty($svipBadgeUrl)) {
                            $svipFrameUrl = $svipBadgeUrl;
                        }

                        // Priority 3: svip_assets avatar_frame
                        if (!$svipFrameUrl && Schema::hasTable('svip_assets')) {
                            $asset = DB::table('svip_assets')
                                ->where('svip_level_id', $activeSvip->svip_level_id)
                                ->where('asset_type', 'avatar_frame')
                                ->where('status', true)
                                ->orderByDesc('id')
                                ->first();
                            if ($asset && !empty($asset->asset_url)) {
                                $svipFrameUrl = $resolveUrl($asset->asset_url);
                            }
                        }

                        // Priority 4: svip_privileges avatar_frame icon_url
                        if (!$svipFrameUrl && Schema::hasTable('svip_privileges')) {
                            $priv = DB::table('svip_privileges')
                                ->where('code', 'avatar_frame')
                                ->first();
                            if ($priv && !empty($priv->icon_url)) {
                                $svipFrameUrl = $resolveUrl($priv->icon_url);
                            }
                        }
                    }
                }
            } catch (\Throwable $e) {
                $svipLevel = 0;
            }

            $userActiveTheme = null;
            try {
                if (Schema::hasTable('user_store_items') && Schema::hasTable('store_items')) {
                    $ownedTheme = \App\Models\UserStoreItem::with('storeItem')
                        ->where('user_id', $user->id)
                        ->where('type', 'theme')
                        ->where('is_equipped', true)
                        ->where(fn($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                        ->latest()
                        ->first();
                    if ($ownedTheme && $ownedTheme->storeItem && $ownedTheme->storeItem->is_active) {
                        $t = $ownedTheme->storeItem;
                        $userActiveTheme = [
                            'id'               => $t->id,
                            'name'             => $t->name,
                            'format'           => $t->format,
                            'asset_url'        => $t->full_asset_url,
                            'thumbnail_url'    => $t->full_thumbnail_url,
                            'primary_color'    => $t->primary_color,
                            'background_color' => $t->background_color,
                        ];
                    }
                }
            } catch (\Throwable $e) {}

            $isVerified = (bool) ($user->is_verified ?? false) || $kycStatus === 'approved' || $kycStatus === 'verified';

            $userPayload = [
                'id'                   => $user->id,
                'coins'                => (int) ($user->coins ?? 0),
                'balance'              => (int) ($user->coins ?? 0),
                'beans'                => $beans,
                'level'                => (int) ($user->level ?? 1),
                'level_number'         => (int) ($user->level ?? 1),
                'charm_level'          => (int) ($user->charm_level ?? 1),
                'is_verified'          => $isVerified,
                'kyc_status'           => $kycStatus,
                'is_locked'            => (bool) ($user->is_locked ?? false),
                'is_active'            => (bool) ($user->is_active ?? true),
                'svip_level'           => $svipLevel,
                'svip_level_name'      => $svipLevelName,
                'svip_days_remaining'  => $svipDaysRemaining,
                'svip_frame_url'       => $svipFrameUrl,
                'svip_badge_url'       => $svipBadgeUrl,
                'gifts_received_count' => $giftsReceivedCount,
                'gifts_received_total' => $giftsReceivedTotal,
                'active_theme'         => $userActiveTheme,
            ];
        }

        $globalAppTheme = null;
        try {
            if (Schema::hasTable('store_items') && Schema::hasColumn('store_items', 'is_global_app_theme')) {
                $gt = \App\Models\StoreItem::where('type', 'theme')
                    ->where('is_active', true)
                    ->where('is_global_app_theme', true)
                    ->first();
                if ($gt) {
                    $globalAppTheme = [
                        'id'               => $gt->id,
                        'name'             => $gt->name,
                        'format'           => $gt->format,
                        'asset_url'        => $gt->full_asset_url,
                        'thumbnail_url'    => $gt->full_thumbnail_url,
                        'primary_color'    => $gt->primary_color,
                        'background_color' => $gt->background_color,
                    ];
                }
            }
        } catch (\Throwable $e) {}

        $appColors = null;
        $appButtons = null;
        try {
            $appColors = \App\Http\Controllers\Admin\AppThemeColorController::currentColors();
            $appButtons = \App\Http\Controllers\Admin\AppButtonIconController::currentIconsMap();
        } catch (\Throwable $e) {}

        $streamingEngine = null;
        try {
            $ss = \App\Models\StreamingSetting::getSettings();
            if ($ss) {
                $isAgora = ($ss->active_driver === 'agora');
                $streamingEngine = [
                    'active_driver' => $ss->active_driver ?: 'agora',
                    'is_agora'      => $isAgora,
                    'is_vps'        => !$isAgora,
                    'agora_app_id'  => $isAgora ? ($ss->agora_app_id ?: '') : '',
                ];
            }
        } catch (\Throwable $e) {}

        return response()->json([
            'status'           => true,
            'server_time'      => now()->timestamp,
            'versions'         => $versions,
            'global_app_theme' => $globalAppTheme,
            'app_colors'       => $appColors,
            'app_buttons'      => $appButtons,
            'streaming_engine' => $streamingEngine,
            'user'             => $userPayload,
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }
}
