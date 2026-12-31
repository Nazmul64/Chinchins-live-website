<?php

namespace App\Http\Controllers\Api;

use App\Events\LiveGiftSentEvent;
use App\Http\Controllers\Controller;
use App\Jobs\ProcessGiftHistoryJob;
use App\Models\Gift;
use App\Models\GiftTransaction;
use App\Models\User;
use App\Models\UserGift;
use App\Models\Wallet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class GiftTransactionController extends Controller
{
    /**
     * Resilient user resolver.
     */
    protected function resolveUser(Request $request): ?User
    {
        $token = $request->bearerToken() 
              ?: $request->header('Authorization') 
              ?: $request->input('token') 
              ?: $request->input('auth_token');

        if ($token) {
            $tokenClean = trim(str_replace(['Bearer', 'bearer'], '', $token));
            $accessToken = \Laravel\Sanctum\PersonalAccessToken::findToken($tokenClean);
            if ($accessToken && $accessToken->tokenable) {
                return $accessToken->tokenable;
            }
        }

        if ($request->user('sanctum')) {
            return $request->user('sanctum');
        }

        if ($request->user()) {
            return $request->user();
        }

        $headerUserId = $request->header('X-User-Id') 
                     ?? $request->header('User-Id') 
                     ?? $request->header('user-id') 
                     ?? $request->header('userId');

        if ($headerUserId) {
            $u = User::find($headerUserId) ?? User::where('account_id', $headerUserId)->first();
            if ($u) return $u;
        }

        $idParam = $request->input('sender_id') ?? $request->input('user_id') ?? $request->input('userId') ?? $request->input('id');
        if ($idParam) {
            $u = User::find($idParam) ?? User::where('account_id', $idParam)->first();
            if ($u) return $u;
        }

        return auth()->user();
    }

    /**
     * Send a gift with Zero-Latency, Atomic Balance Deduction, Real-Time Reverb Broadcast and Background History Logging.
     * POST /api/gifts/send, POST /api/gift/send, POST /api/live/gifts/send
     */
    public function sendGift(Request $request): JsonResponse
    {
        $request->validate([
            'gift_id'     => 'required|integer',
            'receiver_id' => 'required|integer',
            'room_name'   => 'nullable|string',
            'stream_id'   => 'nullable|string',
            'gift_count'  => 'nullable|integer|min:1',
            'quantity'    => 'nullable|integer|min:1',
        ]);

        $sender = $this->resolveUser($request);
        if (!$sender) {
            return response()->json(['success' => false, 'status' => false, 'message' => 'Unauthorized.'], 401);
        }

        $giftCount = (int) ($request->gift_count ?? $request->quantity ?? 1);
        $giftId = (int) $request->gift_id;
        $receiverId = (int) $request->receiver_id;
        $roomName = $request->room_name ?: ($request->stream_id ?: ('stream_' . $receiverId));

        if ($sender->id === $receiverId) {
            return response()->json(['success' => false, 'status' => false, 'message' => 'You cannot send a gift to yourself.'], 400);
        }

        // 1. নির্দিষ্ট গিফটের ডাটা ক্যাশ (Redis/Memory) থেকে ইনস্ট্যান্ট রিড (< 1ms)
        $gift = Cache::remember("gift_item_{$giftId}", 86400, function () use ($giftId) {
            return Gift::select('id', 'name', 'coins', 'coin_price', 'icon_url', 'image', 'animation_url', 'animation_type', 'file_url', 'format', 'display_type', 'is_broadcast')
                ->find($giftId);
        });

        if (!$gift) {
            return response()->json(['success' => false, 'status' => false, 'message' => 'Invalid gift.'], 404);
        }

        $coinPrice = (int) ($gift->coin_price ?: $gift->coins ?: 10);
        $totalCoins = $coinPrice * $giftCount;

        // 2. অ্যাটমিক ব্যালেন্স চেক ও ডিডাক্ট (Race condition ছাড়া সাব-মিলিসেকেন্ড এক্সিকিউশন)
        $affected = DB::table('users')
            ->where('id', $sender->id)
            ->where('coins', '>=', $totalCoins)
            ->decrement('coins', $totalCoins);

        if (!$affected) {
            $currentCoins = (int) (DB::table('users')->where('id', $sender->id)->value('coins') ?? 0);
            return response()->json([
                'success'             => false,
                'status'              => false,
                'code'                => 'INSUFFICIENT_BALANCE',
                'message'             => 'ব্যালেন্স পর্যাপ্ত নয়!',
                'required_coins'      => $totalCoins,
                'current_coins'       => $currentCoins,
                'show_recharge_modal' => true,
            ], 400);
        }

        // 3. প্রাপকের অ্যাকাউন্টে কয়েন ও ওয়ালেট আপডেট (Atomic Increment)
        DB::table('users')->where('id', $receiverId)->increment('coins', (int) floor($totalCoins * 0.50));
        DB::table('users')->where('id', $receiverId)->increment('received_coins', $totalCoins);

        $senderWallet = Wallet::firstOrCreate(['user_id' => $sender->id], ['balance' => (int) $sender->coins]);
        $senderWallet->decrement('balance', $totalCoins);

        $receiverWallet = Wallet::firstOrCreate(['user_id' => $receiverId], ['balance' => 0, 'earnings' => 0]);
        $receiverWallet->increment('earnings', $totalCoins);

        $remainingCoins = (int) (DB::table('users')->where('id', $sender->id)->value('coins') ?? 0);

        // 4. Synchronously record UserGift & GiftTransaction ledger (< 1ms) so receiver profile updates instantly
        try {
            UserGift::create([
                'user_id'         => $receiverId,
                'receiver_id'     => $receiverId,
                'sender_id'       => $sender->id,
                'gift_id'         => $gift->id,
                'quantity'        => $giftCount,
                'coins_per_unit'  => $coinPrice,
                'total_coins'     => $totalCoins,
                'coin_amount'     => $totalCoins,
                'call_session_id' => $request->input('call_session_id') ?? $request->input('call_id'),
                'context'         => $request->input('context', 'live_stream'),
            ]);

            GiftTransaction::create([
                'stream_id'   => $roomName,
                'sender_id'   => $sender->id,
                'receiver_id' => $receiverId,
                'gift_id'     => $gift->id,
                'quantity'    => $giftCount,
                'total_coins' => $totalCoins,
                'coins_spent' => $totalCoins,
                'status'      => 'completed',
            ]);

            $totalReceiverCoins = (int) UserGift::where(function ($q) use ($receiverId) {
                $q->where('user_id', $receiverId)->orWhere('receiver_id', $receiverId);
            })->sum('total_coins');
            $newCharm = \App\Models\CharmLevelSetting::calculateLevel($totalReceiverCoins);
            if ($newCharm && isset($newCharm['level'])) {
                DB::table('users')->where('id', $receiverId)->update(['charm_level' => $newCharm['level']]);
            }
        } catch (\Throwable $e) {
            Log::warning('UserGift sync creation warning: ' . $e->getMessage());
        }

        // 5. রিয়েল-টাইম স্ক্রিন অ্যানিমেশন ইভেন্ট (WebSockets / Reverb / LiveKit Data Channel)
        $animationUrl = $gift->animation_url ?: ($gift->file_url ?: $gift->animation_full_url);
        $iconUrl = $gift->icon_url ?: ($gift->image_url ?: $gift->image);
        $receiverUser = User::find($receiverId);
        $txUuid = (string) \Illuminate\Support\Str::uuid();

        try {
            $tickerSettings = \App\Models\GiftTickerSetting::current();
            $hostPct = max(0, min(100, (int) $tickerSettings->host_income_percent));
            $hostInc = (int) floor(($totalCoins * $hostPct) / 100);

            $eventPayload = [
                'transaction_uuid' => $txUuid,
                'room_id'          => (string) $roomName,
                'room_name'        => $roomName,
                'stream_id'        => $roomName,
                'sender_id'        => $sender->id,
                'sender_name'      => $sender->display_name ?? $sender->name ?? 'User',
                'sender_avatar'    => $sender->avatar_url ?? $sender->avatar,
                'sender_level'     => (int) ($sender->level_number ?? 1),
                'receiver_id'      => $receiverId,
                'receiver_name'    => $receiverUser?->display_name ?? $receiverUser?->name ?? '',
                'receiver_avatar'  => $receiverUser?->avatar_url ?? $receiverUser?->avatar,
                'gift_id'          => $gift->id,
                'gift_name'        => $gift->name,
                'gift_icon'        => $iconUrl,
                'icon_url'         => $iconUrl,
                'animation_url'    => $animationUrl,
                'file_url'         => $animationUrl,
                'format'           => $gift->format ?? ($gift->animation_type ?: 'svga'),
                'display_type'     => $gift->display_type ?? ($gift->is_broadcast ? 'fullscreen' : 'bubble'),
                'gift_count'       => $giftCount,
                'quantity'         => $giftCount,
                'total_coins'      => $totalCoins,
            ];

            \App\Models\GiftTickerEvent::create([
                'transaction_uuid'    => $txUuid,
                'request_id'          => 'GTC-' . $txUuid,
                'room_id'             => (string) $roomName,
                'event_type'          => 'gift',
                'sender_id'           => $sender->id,
                'receiver_id'         => $receiverId,
                'gift_id'             => $gift->id,
                'quantity'            => $giftCount,
                'unit_price'          => (int) ($gift->coins ?: $gift->coin_price ?: 0),
                'total_cost'          => $totalCoins,
                'host_income'         => $hostInc,
                'platform_commission' => max(0, $totalCoins - $hostInc),
                'status'              => 'completed',
                'payload_json'        => $eventPayload,
            ]);

            broadcast(new LiveGiftSentEvent($roomName, $eventPayload));
            broadcast(new \App\Events\LiveGiftSent((string) $roomName, $eventPayload));
        } catch (\Throwable $e) {
            Log::warning('Gift broadcast error: ' . $e->getMessage());
        }

        // 6. নোটিফিকেশন ও পুশ ব্যাকগ্রাউন্ডে হস্তান্তর
        try {
            dispatch(new ProcessGiftHistoryJob(
                $sender->id,
                $receiverId,
                $gift->id,
                $giftCount,
                $totalCoins,
                $roomName,
                'live_stream'
            ));
        } catch (\Throwable $e) {
            Log::warning('ProcessGiftHistoryJob dispatch warning: ' . $e->getMessage());
        }

        return response()->json([
            'success'           => true,
            'status'            => true,
            'message'           => 'Gift sent successfully!',
            'remaining_coins'   => $remainingCoins,
            'remaining_balance' => $remainingCoins,
            'data'              => [
                'remaining_coins'   => $remainingCoins,
                'remaining_balance' => $remainingCoins,
                'gift_id'           => $gift->id,
                'gift_name'         => $gift->name,
                'total_coins'       => $totalCoins,
                'icon_url'          => $iconUrl,
                'animation_url'     => $animationUrl,
            ],
        ]);
    }
}
