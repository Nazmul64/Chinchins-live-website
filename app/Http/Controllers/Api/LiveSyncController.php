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
            try {
                if (Schema::hasTable('user_svip_memberships')) {
                    $activeSvip = DB::table('user_svip_memberships')
                        ->where('user_id', $user->id)
                        ->where('status', 'active')
                        ->orderByDesc('id')
                        ->first();
                    if ($activeSvip && isset($activeSvip->svip_level_id)) {
                        $lvl = DB::table('svip_levels')->where('id', $activeSvip->svip_level_id)->first();
                        $svipLevel = (int) ($lvl->level_number ?? 0);
                    }
                }
            } catch (\Throwable $e) {
                $svipLevel = 0;
            }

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
                'gifts_received_count' => $giftsReceivedCount,
                'gifts_received_total' => $giftsReceivedTotal,
            ];
        }

        return response()->json([
            'status'      => true,
            'server_time' => now()->timestamp,
            'versions'    => $versions,
            'user'        => $userPayload,
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }
}
