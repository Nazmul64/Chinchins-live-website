<?php

namespace App\Services;

use App\Events\LiveGiftSentEvent;
use App\Models\Gift;
use App\Models\GiftTransaction;
use App\Models\LiveRoom;
use App\Models\LiveStream;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GiftService
{
    /**
     * Process FinTech-grade virtual gift transaction with pessimistic row lock.
     */
    public function processGift(User $sender, array $data): GiftTransaction
    {
        return DB::transaction(function () use ($sender, $data) {
            // 1. Idempotency Gate
            if (!empty($data['idempotency_key'])) {
                $existingTx = GiftTransaction::where('idempotency_key', $data['idempotency_key'])->first();
                if ($existingTx) {
                    return $existingTx;
                }
            }

            $quantity = max(1, (int) ($data['quantity'] ?? 1));
            $gift = Gift::where('is_active', true)->findOrFail($data['gift_id']);
            $pricePerUnit = (int) ($gift->coin_price ?? $gift->coins ?? 100);
            $totalCost = $pricePerUnit * $quantity;

            // 2. Pessimistic Row Lock on Sender's Wallet
            $senderWallet = Wallet::where('user_id', $sender->id)->lockForUpdate()->first();
            if (!$senderWallet) {
                $senderWallet = Wallet::create([
                    'user_id'  => $sender->id,
                    'balance'  => (int) ($sender->coins ?? 0),
                    'earnings' => 0,
                ]);
                $senderWallet = Wallet::where('user_id', $sender->id)->lockForUpdate()->first();
            }

            if ($senderWallet->balance < $totalCost) {
                throw ValidationException::withMessages([
                    'balance' => ['Insufficient coin balance for this transaction. Required: ' . $totalCost . ', Available: ' . $senderWallet->balance]
                ]);
            }

            // 3. Deduct Diamonds ONLY from Sender's Spending Wallet
            $senderWallet->decrement('balance', $totalCost);
            $sender->decrement('coins', $totalCost);

            // Detect whether recipient is Main Host or Co-Host (strictly isolated earnings!)
            $roomId = $data['live_room_id'] ?? $data['stream_id'] ?? null;
            $recipientId = (int) $data['receiver_id'];
            $recipientRole = $data['recipient_role'] ?? 'main_host';
            $liveStream = null;

            if (!empty($roomId)) {
                $liveRoom = LiveRoom::where('id', $roomId)->orWhere('channel_name', $roomId)->first();
                if ($liveRoom) {
                    $liveRoom->increment('total_diamonds_earned', $totalCost);
                }
                $liveStream = LiveStream::where('id', $roomId)->orWhere('channel_name', $roomId)->first();
                if ($liveStream) {
                    $liveStream->increment('total_diamonds_earned', $totalCost);
                    if ((int) $liveStream->host_id !== $recipientId) {
                        $recipientRole = 'co_host';
                    }
                }
            }

            // 4. Store Transaction Log first (atomic inside DB::transaction)
            $transaction = GiftTransaction::create([
                'idempotency_key' => $data['idempotency_key'] ?? ('tx_' . time() . '_' . rand(1000, 9999)),
                'sender_id'       => $sender->id,
                'receiver_id'     => $recipientId,
                'recipient_role'  => $recipientRole,
                'live_room_id'    => $roomId,
                'stream_id'       => (string) $roomId,
                'gift_id'         => $gift->id,
                'quantity'        => $quantity,
                'total_coins'     => $totalCost,
                'coins_spent'     => $totalCost,
                'status'          => 'completed',
            ]);

            // 4b. Deposit received gift into Recipient's Profile Gift Collection (user_gifts)
            try {
                if (class_exists(\App\Models\UserGift::class)) {
                    \App\Models\UserGift::create([
                        'sender_id'   => $sender->id,
                        'receiver_id' => $recipientId,
                        'gift_id'     => $gift->id,
                        'quantity'    => $quantity,
                        'coins'       => $totalCost,
                    ]);
                }
            } catch (\Throwable $e) {}

            // 5. Credit Recipient's Separate Creator R-Coin Earnings Wallet (Commission + Conversion applied)
            $earningResult = app(CreatorEarningsService::class)->creditGiftEarning(
                giftTransactionId: (int) $transaction->id,
                senderId: (int) $sender->id,
                recipientId: $recipientId,
                recipientRole: $recipientRole,
                giftId: (int) $gift->id,
                quantity: $quantity,
                diamondValue: (float) $totalCost,
                liveRoomId: $roomId ? (string) $roomId : null
            );

            $transaction->update([
                'commission_diamonds' => $earningResult['commission_diamonds'],
                'rcoins_earned'       => $earningResult['rcoins_earned'],
            ]);

            // Keep legacy Wallet.earnings synced (NOT Wallet.balance / NOT User.coins!)
            $receiverWallet = Wallet::firstOrCreate(
                ['user_id' => $recipientId],
                ['balance' => 0, 'earnings' => 0]
            );
            $receiverWallet->increment('earnings', (int) round($earningResult['rcoins_earned']));

            // 5b. Host & Agency Commission Engine (safe, idempotent, active registered hosts only)
            try {
                app(\App\Services\HostAgency\CommissionEngineService::class)->processEarningForReceiver(
                    (int) $data['receiver_id'],
                    $totalCost,
                    'gift_transaction',
                    (int) $transaction->id,
                    [
                        'sender_id' => $sender->id,
                        'gift_id'   => $gift->id,
                        'quantity'  => $quantity,
                        'room_id'   => $roomId,
                    ]
                );
            } catch (\Throwable $e) {}

            // 5c. SVIP / Rich / Charm Leaderboard Engine (Sender -> Rich, Receiver -> Charm, idempotent)
            try {
                app(LeaderboardService::class)->recordGiftTransaction(
                    transactionId: (int) $transaction->id,
                    senderId: (int) $sender->id,
                    receiverId: $recipientId,
                    diamondPrice: (float) $totalCost,
                    meta: [
                        'gift_id'  => $gift->id,
                        'quantity' => $quantity,
                        'room_id'  => $roomId,
                    ]
                );
            } catch (\Throwable $e) {}

            // 5d. SVIP0-SVIP8 Monthly Points Engine (1 Point per 1,000 eligible Diamonds, idempotent)
            try {
                app(SvipMembershipService::class)->earnPointsFromDiamonds(
                    userId: (int) $sender->id,
                    diamondAmount: (float) $totalCost,
                    sourceType: 'gift_spending',
                    referenceId: (int) $transaction->id,
                    idempotencyKey: 'svip_gift_' . $transaction->id
                );
            } catch (\Throwable $e) {}

            // 6. Broadcast Real-Time Animation Payload
            $broadcastPayload = [
                'transaction_id'      => $transaction->id,
                'live_room_id'        => $roomId,
                'stream_id'           => $roomId,
                'sender_id'           => $sender->id,
                'sender_name'         => $sender->display_name ?? $sender->name,
                'sender_avatar'       => $sender->avatar_url,
                'gift_id'             => $gift->id,
                'gift_name'           => $gift->name,
                'gift_icon'           => $gift->icon_url,
                'animation_asset_url' => $gift->animation_asset_url,
                'animation_type'      => $gift->animation_type ?? 'svg',
                'quantity'            => $quantity,
                'total_coins'         => $totalCost,
                'created_at'          => now()->toIso8601String(),
            ];

            if (!empty($roomId)) {
                try {
                    broadcast(new LiveGiftSentEvent($roomId, $broadcastPayload))->toOthers();

                    // 🌟 Broadcast Global Top Banner Sliding Alert for Room
                    $receiverUser = User::find($data['receiver_id']);
                    broadcast(new \App\Events\GlobalTopGiftBannerEvent($roomId, [
                        'sender_id'        => $sender->id,
                        'sender_name'      => $sender->display_name ?? $sender->name,
                        'sender_avatar'    => $sender->avatar_url,
                        'receiver_id'      => $data['receiver_id'],
                        'receiver_name'    => $receiverUser?->display_name ?? $receiverUser?->name ?? 'Host',
                        'receiver_avatar'  => $receiverUser?->avatar_url,
                        'gift_id'          => $gift->id,
                        'gift_name'        => $gift->name ?? 'Coins',
                        'gift_icon'        => $gift->icon_url ?? asset('assets/coin.png'),
                        'animation_url'    => $gift->animation_url ?? $gift->animation_asset_url,
                        'amount'           => $totalCost,
                        'quantity'         => $quantity,
                        'banner_duration'  => 4,
                    ]))->toOthers();
                } catch (\Throwable $e) {}
            }

            return $transaction;
        });
    }
}
