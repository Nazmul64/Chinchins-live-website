<?php

namespace App\Http\Controllers\Api;

use App\Events\LiveGiftSent;
use App\Http\Controllers\Controller;
use App\Models\Gift;
use App\Models\GiftTickerEvent;
use App\Models\GiftTickerSetting;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LiveGiftTickerController extends Controller
{
    public function tickerSettings(string $room): JsonResponse
    {
        $settings = GiftTickerSetting::current();

        return response()->json([
            'success'  => true,
            'room_id'  => $room,
            'settings' => $settings,
            'data'     => $settings,
        ]);
    }

    public function recentEvents(string $room): JsonResponse
    {
        $events = GiftTickerEvent::where('room_id', $room)
            ->latest('id')
            ->limit(25)
            ->get()
            ->map(fn (GiftTickerEvent $e) => $e->payload_json ?: [
                'transaction_id' => $e->transaction_uuid,
                'room_id'        => $e->room_id,
                'event_type'     => $e->event_type,
                'quantity'       => $e->quantity,
                'total_cost'     => $e->total_cost,
                'created_at'     => $e->created_at?->toIso8601String(),
            ]);

        return response()->json([
            'success' => true,
            'events'  => $events,
            'data'    => $events,
        ]);
    }

    public function listGifts(Request $request): JsonResponse
    {
        $query = Gift::where('is_active', true)->orderBy('sort_order')->orderBy('coins');
        if ($request->filled('category')) {
            $query->where('category', $request->string('category'));
        }

        return response()->json([
            'success' => true,
            'data'    => $query->get(),
        ]);
    }

    public function listCategories(): JsonResponse
    {
        $cats = Gift::where('is_active', true)
            ->select('category')
            ->distinct()
            ->pluck('category')
            ->filter()
            ->values();

        return response()->json([
            'success' => true,
            'data'    => $cats,
        ]);
    }

    /**
     * Atomic, Idempotent, Server-Authoritative Live Gift Send + Reverb Broadcast.
     */
    public function sendGift(Request $request, string $room): JsonResponse
    {
        $data = $request->validate([
            'host_id'        => 'required|integer|exists:users,id',
            'gift_id'        => 'required|integer|exists:gifts,id',
            'quantity'       => 'required|integer|min:1|max:999',
            'request_id'     => 'nullable|string|max:80',
            'event_type'     => 'nullable|in:gift,pk_battle,svip_join',
            'target_room_id' => 'nullable|string|max:64',
        ]);

        $senderAuth = $request->user();
        $requestId = $data['request_id'] ?? ('REQ-' . Str::uuid());

        // 1. Idempotency check: prevent double deduction on network retry
        $duplicate = GiftTickerEvent::where('request_id', $requestId)->first();
        if ($duplicate) {
            return response()->json([
                'success' => true,
                'data'    => $duplicate->payload_json,
                'idempotent' => true,
            ]);
        }

        $gift = Gift::where('id', $data['gift_id'])->where('is_active', true)->first();
        if (!$gift) {
            return response()->json(['success' => false, 'message' => 'Selected gift is unavailable.'], 422);
        }

        $settings = GiftTickerSetting::current();
        $unitPrice = (int) ($gift->coins ?: $gift->coin_price ?: 0);
        $quantity = (int) $data['quantity'];
        $totalCost = $unitPrice * $quantity;
        $hostRate = max(0, min(100, (int) $settings->host_income_percent));
        $hostIncome = (int) floor(($totalCost * $hostRate) / 100);
        $commission = max(0, $totalCost - $hostIncome);

        $eventRecord = null;
        $newBalance = 0;

        try {
            DB::transaction(function () use (
                $senderAuth, $data, $room, $gift, $requestId,
                $unitPrice, $quantity, $totalCost, $hostIncome, $commission,
                &$eventRecord, &$newBalance
            ) {
                // Row-lock sender & host for financial safety
                $sender = User::where('id', $senderAuth->id)->lockForUpdate()->firstOrFail();
                $receiver = User::where('id', $data['host_id'])->lockForUpdate()->firstOrFail();

                $currentCoins = (int) ($sender->coins ?? 0);
                if ($totalCost > 0 && $currentCoins < $totalCost) {
                    abort(422, 'Insufficient coin balance.');
                }

                // Deduct sender coins
                if ($totalCost > 0) {
                    $sender->coins = $currentCoins - $totalCost;
                    $sender->save();
                }
                $newBalance = (int) $sender->coins;

                // Credit host income (diamonds/beans)
                if ($hostIncome > 0) {
                    if (isset($receiver->diamonds)) {
                        $receiver->diamonds = (int) $receiver->diamonds + $hostIncome;
                    }
                    if (isset($receiver->total_earned_coins)) {
                        $receiver->total_earned_coins = (int) $receiver->total_earned_coins + $hostIncome;
                    }
                    $receiver->save();
                }

                $txnUuid = 'TXN-' . strtoupper(Str::random(10));
                $senderAvatar = $sender->avatar_url ?? $sender->profile_photo_url ?? $sender->avatar ?? '';
                if ($senderAvatar && !str_starts_with($senderAvatar, 'http')) {
                    $senderAvatar = url('/' . ltrim($senderAvatar, '/'));
                }
                $receiverAvatar = $receiver->avatar_url ?? $receiver->profile_photo_url ?? $receiver->avatar ?? '';
                if ($receiverAvatar && !str_starts_with($receiverAvatar, 'http')) {
                    $receiverAvatar = url('/' . ltrim($receiverAvatar, '/'));
                }

                $payload = [
                    'event'          => 'LiveGiftSent',
                    'transaction_id' => $txnUuid,
                    'room_id'        => $room,
                    'event_type'     => $data['event_type'] ?? 'gift',
                    'target_room_id' => $data['target_room_id'] ?? $room,
                    'sender'         => [
                        'id'     => $sender->id,
                        'name'   => $sender->display_name ?? $sender->name,
                        'avatar' => $senderAvatar,
                        'level'  => $sender->level_number ?? 1,
                    ],
                    'receiver'       => [
                        'id'     => $receiver->id,
                        'name'   => $receiver->display_name ?? $receiver->name,
                        'avatar' => $receiverAvatar,
                    ],
                    'gift'           => [
                        'id'        => $gift->id,
                        'name'      => $gift->name,
                        'image'     => $gift->image_url ?: $gift->image,
                        'animation' => $gift->animation_url ?? null,
                        'price'     => $unitPrice,
                        'type'      => $gift->category ?? 'normal',
                    ],
                    'quantity'       => $quantity,
                    'total_cost'     => $totalCost,
                    'host_income'    => $hostIncome,
                    'created_at'     => now()->toIso8601String(),
                ];

                $eventRecord = GiftTickerEvent::create([
                    'transaction_uuid'    => $txnUuid,
                    'request_id'          => $requestId,
                    'room_id'             => $room,
                    'event_type'          => $data['event_type'] ?? 'gift',
                    'sender_id'           => $sender->id,
                    'receiver_id'         => $receiver->id,
                    'gift_id'             => $gift->id,
                    'quantity'            => $quantity,
                    'unit_price'          => $unitPrice,
                    'total_cost'          => $totalCost,
                    'host_income'         => $hostIncome,
                    'platform_commission' => $commission,
                    'target_room_id'      => $data['target_room_id'] ?? $room,
                    'status'              => 'completed',
                    'payload_json'        => $payload,
                ]);
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }

        // Broadcast ONLY after transaction committed!
        try {
            broadcast(new LiveGiftSent($room, $eventRecord->payload_json));
        } catch (\Throwable $e) {
            // Non-fatal if Reverb server is stopped locally
        }

        return response()->json([
            'success'        => true,
            'data'           => $eventRecord->payload_json,
            'wallet_balance' => $newBalance,
        ]);
    }
}
