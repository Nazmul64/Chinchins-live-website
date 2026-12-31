<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\HonorEconomyService;
use App\Services\LiveSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class HonorSocialAdminController extends Controller
{
    public function index()
    {
        $settings = HonorEconomyService::getAllSettings();
        $charmLevels = DB::table('charm_level_settings')->orderBy('level')->get();
        $achievements = DB::table('achievement_definitions')->orderBy('sort_order')->orderBy('id')->get();
        $withdrawals = DB::table('creator_withdrawals as w')
            ->leftJoin('users as u', 'u.id', '=', 'w.user_id')
            ->orderByDesc('w.id')
            ->limit(40)
            ->select(['w.*', 'u.name as user_name', 'u.account_id as user_account_id'])
            ->get();
        $recentGifts = DB::table('gift_transactions as gt')
            ->leftJoin('users as s', 's.id', '=', 'gt.sender_id')
            ->leftJoin('users as r', 'r.id', '=', 'gt.receiver_id')
            ->leftJoin('gifts as g', 'g.id', '=', 'gt.gift_id')
            ->orderByDesc('gt.id')
            ->limit(40)
            ->select(['gt.*', 's.name as sender_name', 'r.name as receiver_name', 'g.name as gift_name'])
            ->get();

        $stats = [
            'total_host_diamonds' => (float) DB::table('creator_earnings_wallets')->sum('total_lifetime_rcoins'),
            'pending_withdrawals' => (int) DB::table('creator_withdrawals')->where('status', 'pending')->count(),
            'active_relationships'=> (int) DB::table('close_friend_relationships')->where('status', 'active')->count(),
            'total_achievements'  => (int) DB::table('achievement_definitions')->where('is_active', true)->count(),
        ];

        $cardBackgrounds = \App\Models\HostProfileCardBackground::orderBy('id')->get();

        return view('admin.honor-social.index', compact(
            'settings',
            'charmLevels',
            'achievements',
            'withdrawals',
            'recentGifts',
            'stats',
            'cardBackgrounds'
        ));
    }

    public function saveSettings(Request $request): JsonResponse
    {
        $allowedKeys = [
            'host_gift_share_percent'           => 'earnings',
            'platform_gift_share_percent'       => 'earnings',
            'coin_to_diamond_rate'              => 'earnings',
            'min_host_withdrawal_diamonds'      => 'withdrawals',
            'max_host_withdrawal_diamonds'      => 'withdrawals',
            'close_friends_enabled'             => 'close_friends',
            'close_friends_max_slots'           => 'close_friends',
            'close_friends_invite_cost'         => 'close_friends',
            'close_friends_reward_enabled'      => 'close_friends',
            'close_friends_reward_recipient'    => 'close_friends',
            'close_friends_sender_reward'       => 'close_friends',
            'close_friends_receiver_reward'     => 'close_friends',
            'close_friends_invite_expire_hours' => 'close_friends',
            'close_friends_daily_limit'         => 'close_friends',
        ];

        foreach ($allowedKeys as $key => $group) {
            if ($request->has($key)) {
                HonorEconomyService::setSetting($key, $request->input($key), $group);
            }
        }

        LiveSyncService::bump(['hosts', 'wallet', 'gifts', 'badges', 'global']);

        return response()->json([
            'status'  => true,
            'message' => 'Configuration saved & synced live to app via AJAX!',
        ]);
    }

    public function saveCharmLevel(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id'             => ['nullable', 'integer'],
            'level'          => ['required', 'integer', 'min:1', 'max:200'],
            'title'          => ['required', 'string', 'max:100'],
            'required_coins' => ['required', 'integer', 'min:0'],
            'badge_icon'     => ['nullable', 'string', 'max:60'],
            'badge_color'    => ['nullable', 'string', 'max:30'],
        ]);

        if (!empty($validated['id'])) {
            DB::table('charm_level_settings')->where('id', $validated['id'])->update([
                'level'          => $validated['level'],
                'title'          => $validated['title'],
                'required_coins' => $validated['required_coins'],
                'badge_icon'     => $validated['badge_icon'] ?: '💎',
                'badge_color'    => $validated['badge_color'] ?: '#8B5CF6',
                'updated_at'     => now(),
            ]);
        } else {
            DB::table('charm_level_settings')->insert([
                'level'          => $validated['level'],
                'title'          => $validated['title'],
                'required_coins' => $validated['required_coins'],
                'badge_icon'     => $validated['badge_icon'] ?: '💎',
                'badge_color'    => $validated['badge_color'] ?: '#8B5CF6',
                'created_at'     => now(),
                'updated_at'     => now(),
            ]);
        }

        LiveSyncService::bump(['badges', 'leaderboard', 'hosts']);
        return response()->json(['status' => true, 'message' => 'Charm Level saved & synced live!']);
    }

    public function saveAchievement(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id'                => ['nullable', 'integer'],
            'name'              => ['required', 'string', 'max:120'],
            'description'       => ['nullable', 'string', 'max:255'],
            'icon'              => ['nullable', 'string', 'max:60'],
            'requirement_type'  => ['required', 'string', 'max:60'],
            'requirement_value' => ['required', 'integer', 'min:1'],
            'reward_amount'     => ['nullable', 'integer', 'min:0'],
            'is_active'         => ['nullable', 'boolean'],
        ]);

        $payload = [
            'name'              => $validated['name'],
            'description'       => $validated['description'] ?? '',
            'icon'              => $validated['icon'] ?: '🏆',
            'requirement_type'  => $validated['requirement_type'],
            'requirement_value' => $validated['requirement_value'],
            'reward_amount'     => (int) ($validated['reward_amount'] ?? 0),
            'is_active'         => $request->boolean('is_active', true),
            'updated_at'        => now(),
        ];

        if (!empty($validated['id'])) {
            DB::table('achievement_definitions')->where('id', $validated['id'])->update($payload);
        } else {
            $payload['code'] = Str::slug($validated['name'], '_') . '_' . Str::lower(Str::random(4));
            $payload['reward_type'] = 'badge';
            $payload['sort_order'] = ((int) DB::table('achievement_definitions')->max('sort_order')) + 1;
            $payload['created_at'] = now();
            DB::table('achievement_definitions')->insert($payload);
        }

        LiveSyncService::bump(['badges', 'rewards', 'global']);
        return response()->json(['status' => true, 'message' => 'Achievement saved & synced live!']);
    }

    public function processHostWithdrawal(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'action'     => ['required', 'in:approve,complete,reject'],
            'admin_note' => ['nullable', 'string', 'max:255'],
        ]);

        $res = DB::transaction(function () use ($id, $validated) {
            $wd = DB::table('creator_withdrawals')->where('id', $id)->lockForUpdate()->first();
            if (!$wd) {
                return ['error' => true, 'message' => 'Withdrawal not found'];
            }
            if (in_array($wd->status, ['completed', 'rejected', 'cancelled'], true)) {
                return ['error' => true, 'message' => "Withdrawal already {$wd->status}"];
            }

            $wallet = HonorEconomyService::ensureHostWallet((int) $wd->user_id);
            $amount = (float) $wd->rcoins_amount;
            $action = $validated['action'];

            if ($action === 'approve') {
                DB::table('creator_withdrawals')->where('id', $id)->update([
                    'status'       => 'approved',
                    'admin_note'   => $validated['admin_note'] ?? 'Approved by Admin',
                    'processed_by' => auth()->id(),
                    'processed_at' => now(),
                    'updated_at'   => now(),
                ]);
            } elseif ($action === 'complete') {
                $newPending = max(0, round(((float) $wallet->pending_withdrawal_rcoins) - $amount, 2));
                $newWithdrawn = round(((float) $wallet->total_withdrawn_rcoins) + $amount, 2);

                DB::table('creator_earnings_wallets')->where('user_id', $wd->user_id)->update([
                    'pending_withdrawal_rcoins' => $newPending,
                    'total_withdrawn_rcoins'    => $newWithdrawn,
                    'updated_at'                => now(),
                ]);
                DB::table('creator_withdrawals')->where('id', $id)->update([
                    'status'       => 'completed',
                    'admin_note'   => $validated['admin_note'] ?? 'Paid & completed',
                    'processed_by' => auth()->id(),
                    'processed_at' => now(),
                    'updated_at'   => now(),
                ]);
            } elseif ($action === 'reject') {
                $newPending = max(0, round(((float) $wallet->pending_withdrawal_rcoins) - $amount, 2));
                $newAvailable = round(((float) $wallet->available_rcoins) + $amount, 2);

                DB::table('creator_earnings_wallets')->where('user_id', $wd->user_id)->update([
                    'available_rcoins'          => $newAvailable,
                    'pending_withdrawal_rcoins' => $newPending,
                    'updated_at'                => now(),
                ]);
                DB::table('creator_withdrawals')->where('id', $id)->update([
                    'status'       => 'rejected',
                    'admin_note'   => $validated['admin_note'] ?? 'Rejected by Admin',
                    'processed_by' => auth()->id(),
                    'processed_at' => now(),
                    'updated_at'   => now(),
                ]);
                DB::table('creator_earnings_ledger')->insert([
                    'ledger_ref'    => 'WDF-' . strtoupper(Str::random(10)),
                    'withdrawal_id' => $id,
                    'recipient_id'  => $wd->user_id,
                    'recipient_role'=> 'host',
                    'entry_type'    => 'withdrawal_refund',
                    'diamond_value' => $amount,
                    'rcoins_amount' => $amount,
                    'balance_after' => $newAvailable,
                    'note'          => "Withdrawal {$wd->reference_code} rejected & released",
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ]);
            }

            LiveSyncService::bump(['wallet', 'hosts']);
            return ['error' => false, 'status_after' => $action === 'approve' ? 'approved' : ($action === 'complete' ? 'completed' : 'rejected')];
        });

        if (!empty($res['error'])) {
            return response()->json(['status' => false, 'message' => $res['message']], 422);
        }

        return response()->json([
            'status'       => true,
            'new_status'   => $res['status_after'],
            'message'      => "Withdrawal marked as {$res['status_after']} & synced live!",
        ]);
    }

    public function refundGift(Request $request, int $id): JsonResponse
    {
        $reason = (string) ($request->input('reason') ?: 'Admin refund & ledger reversal');
        $res = HonorEconomyService::refundGiftTransaction($id, auth()->id(), $reason);

        if (empty($res['status'])) {
            return response()->json(['status' => false, 'message' => $res['message'] ?? 'Refund failed'], 422);
        }

        return response()->json([
            'status'  => true,
            'message' => "Gift #{$id} refunded (-{$res['reversed_diamonds']} Host Diamonds, +{$res['refunded_coins']} Viewer Coins) & Charm recalculated!",
        ]);
    }
}
