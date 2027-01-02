<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CoinPackage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RealtimeAjaxSyncController extends Controller
{
    private function resolveMediaUrl(?string $raw): ?string
    {
        if (empty($raw)) {
            return null;
        }
        $clean = str_replace('\\', '/', trim($raw));
        if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
            return $clean;
        }
        $origin = rtrim(request()->getSchemeAndHttpHost(), '/');
        return $origin . '/' . ltrim($clean, '/');
    }

    private function fetchRecentGifts(?int $receiverId, ?int $senderId, ?int $streamId, int $afterGiftId): array
    {
        if (!Schema::hasTable('gift_transactions')) {
            return [];
        }

        $q = DB::table('gift_transactions as gt')
            ->leftJoin('gifts as g', 'g.id', '=', 'gt.gift_id')
            ->leftJoin('users as s', 's.id', '=', 'gt.sender_id')
            ->leftJoin('users as r', 'r.id', '=', 'gt.receiver_id')
            ->where('gt.created_at', '>=', now()->subMinutes(5));

        if ($afterGiftId > 0) {
            $q->where('gt.id', '>', $afterGiftId);
        }

        if ($streamId && $streamId > 0 && Schema::hasColumn('gift_transactions', 'stream_id')) {
            $q->where(function ($sub) use ($streamId, $receiverId) {
                $sub->where('gt.stream_id', $streamId);
                if ($receiverId && $receiverId > 0) {
                    $sub->orWhere('gt.receiver_id', $receiverId);
                }
            });
        } elseif ($receiverId && $senderId) {
            $q->where(function ($sub) use ($receiverId, $senderId) {
                $sub->where(function ($a) use ($receiverId, $senderId) {
                    $a->where('gt.sender_id', $senderId)->where('gt.receiver_id', $receiverId);
                })->orWhere(function ($b) use ($receiverId, $senderId) {
                    $b->where('gt.sender_id', $receiverId)->where('gt.receiver_id', $senderId);
                });
            });
        } elseif ($receiverId) {
            $q->where('gt.receiver_id', $receiverId);
        } else {
            return [];
        }

        $rows = $q->orderBy('gt.id', 'asc')
            ->limit(20)
            ->select([
                'gt.id',
                'gt.sender_id',
                'gt.receiver_id',
                'gt.gift_id',
                'gt.quantity',
                'gt.total_coins',
                'gt.created_at',
                'g.name as gift_name',
                'g.icon_url',
                'g.animation_url',
                'g.price as gift_price',
                's.name as sender_name',
                's.avatar as sender_avatar',
                'r.name as receiver_name',
            ])
            ->get();

        return $rows->map(fn ($row) => [
            'id'            => (int) $row->id,
            'sender_id'     => (int) $row->sender_id,
            'receiver_id'   => (int) $row->receiver_id,
            'sender_name'   => $row->sender_name ?: 'User',
            'sender_avatar' => $this->resolveMediaUrl($row->sender_avatar),
            'receiver_name' => $row->receiver_name ?: 'Host',
            'gift_id'       => (int) $row->gift_id,
            'gift_name'     => $row->gift_name ?: 'Gift',
            'icon_url'      => $this->resolveMediaUrl($row->icon_url),
            'animation_url' => $this->resolveMediaUrl($row->animation_url ?: $row->icon_url),
            'quantity'      => max(1, (int) ($row->quantity ?? 1)),
            'total_coins'   => (int) ($row->total_coins ?? $row->gift_price ?? 0),
            'created_at'    => $row->created_at,
        ])->values()->all();
    }

    /**
     * GET /api/ajax/call-sync
     * Real-time AJAX sync for 1-to-1 Video/Audio Calls (status, instant hangup, gifts, live coins).
     */
    public function callSync(Request $request): JsonResponse
    {
        $user = $request->user('sanctum') ?? $request->user();
        $callId = $request->input('call_id');
        $channelName = trim((string) $request->input('channel_name', ''));
        $peerId = (int) $request->input('peer_id', 0);
        $afterGiftId = (int) $request->input('after_gift_id', 0);

        $session = null;
        if (Schema::hasTable('call_sessions')) {
            $q = DB::table('call_sessions');
            if (!empty($callId) && is_numeric($callId)) {
                $session = $q->where('id', (int) $callId)->first();
            } elseif ($channelName !== '') {
                $session = $q->where('channel_name', $channelName)->orderByDesc('id')->first();
            }
        }

        $callerId = $session ? (int) ($session->caller_id ?? 0) : ($user ? (int) $user->id : 0);
        $receiverId = $session ? (int) ($session->receiver_id ?? 0) : $peerId;
        $status = $session ? strtolower((string) ($session->status ?? 'connected')) : 'connected';

        $gifts = $this->fetchRecentGifts($receiverId, $callerId, null, $afterGiftId);
        $latestGiftId = $afterGiftId;
        foreach ($gifts as $g) {
            if ($g['id'] > $latestGiftId) {
                $latestGiftId = $g['id'];
            }
        }

        $myCoins = $user ? (int) ($user->fresh()->coins ?? 0) : null;

        return response()->json([
            'status'          => true,
            'call_status'     => $status,
            'is_ended'        => in_array($status, ['ended', 'rejected', 'cancelled', 'failed', 'missed'], true),
            'duration_sec'    => (int) ($session->duration_seconds ?? 0),
            'coins_deducted'  => (int) ($session->coins_deducted ?? 0),
            'my_coins'        => $myCoins,
            'latest_gift_id'  => $latestGiftId,
            'gifts'           => $gifts,
            'server_time'     => now()->timestamp,
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    /**
     * GET /api/ajax/live-sync
     * Real-time AJAX sync for Live Streaming rooms (stream status, viewers, host earnings, live gifts).
     */
    public function liveSync(Request $request): JsonResponse
    {
        $user = $request->user('sanctum') ?? $request->user();
        $liveId = (int) $request->input('live_id', 0);
        $channelName = trim((string) $request->input('channel_name', ''));
        $hostId = (int) $request->input('host_id', 0);
        $afterGiftId = (int) $request->input('after_gift_id', 0);

        $stream = null;
        if (Schema::hasTable('live_streams')) {
            if ($liveId > 0) {
                $stream = DB::table('live_streams')->where('id', $liveId)->first();
            } elseif ($channelName !== '') {
                $stream = DB::table('live_streams')->where('channel_name', $channelName)->orderByDesc('id')->first();
            } elseif ($hostId > 0) {
                $hostCol = Schema::hasColumn('live_streams', 'host_id') ? 'host_id' : 'user_id';
                $stream = DB::table('live_streams')->where($hostCol, $hostId)->orderByDesc('id')->first();
            }
        }

        if ($stream && $hostId <= 0) {
            $hostId = (int) ($stream->host_id ?? $stream->user_id ?? 0);
        }

        $streamStatus = $stream ? strtolower((string) ($stream->status ?? 'live')) : 'ended';
        $hasEndedTimestamp = $stream && !empty($stream->ended_at);
        $isEnded = $hasEndedTimestamp || in_array($streamStatus, ['ended', 'closed', 'stopped', 'offline', 'finished'], true);
        $viewerCount = (int) ($stream->viewer_count ?? 0);

        $gifts = $this->fetchRecentGifts($hostId > 0 ? $hostId : null, null, $stream ? (int) $stream->id : ($liveId > 0 ? $liveId : null), $afterGiftId);
        $latestGiftId = $afterGiftId;
        foreach ($gifts as $g) {
            if ($g['id'] > $latestGiftId) {
                $latestGiftId = $g['id'];
            }
        }

        $myCoins = $user ? (int) ($user->fresh()->coins ?? 0) : null;

        return response()->json([
            'status'         => true,
            'stream_status'  => $streamStatus,
            'is_ended'       => $isEnded,
            'viewer_count'   => $viewerCount,
            'my_coins'       => $myCoins,
            'latest_gift_id' => $latestGiftId,
            'gifts'          => $gifts,
            'server_time'    => now()->timestamp,
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    /**
     * GET /api/ajax/party-sync
     * Real-time AJAX sync for Voice & Video Party Chat Rooms (room status, seats, viewers, live gifts).
     */
    public function partySync(Request $request): JsonResponse
    {
        $user = $request->user('sanctum') ?? $request->user();
        $roomId = (int) $request->input('room_id', 0);
        $afterGiftId = (int) $request->input('after_gift_id', 0);

        $room = null;
        if ($roomId > 0 && Schema::hasTable('party_rooms')) {
            $room = DB::table('party_rooms')->where('id', $roomId)->first();
        }

        $hostId = $room ? (int) ($room->host_id ?? $room->user_id ?? 0) : (int) $request->input('host_id', 0);
        $roomStatus = $room ? strtolower((string) ($room->status ?? 'active')) : 'active';
        $isEnded = in_array($roomStatus, ['ended', 'closed', 'stopped'], true);

        $seats = [];
        if ($roomId > 0 && Schema::hasTable('party_room_seats')) {
            $seats = DB::table('party_room_seats as s')
                ->leftJoin('users as u', 'u.id', '=', 's.user_id')
                ->where('s.room_id', $roomId)
                ->orderBy('s.seat_index')
                ->select(['s.seat_index', 's.user_id', 's.is_muted', 's.is_locked', 'u.name', 'u.avatar'])
                ->get()
                ->map(fn ($st) => [
                    'seat_index' => (int) $st->seat_index,
                    'user_id'    => $st->user_id ? (int) $st->user_id : null,
                    'is_muted'   => (bool) ($st->is_muted ?? false),
                    'is_locked'  => (bool) ($st->is_locked ?? false),
                    'name'       => $st->name,
                    'avatar'     => $this->resolveMediaUrl($st->avatar),
                ])->values()->all();
        }

        $gifts = $this->fetchRecentGifts($hostId > 0 ? $hostId : null, null, null, $afterGiftId);
        $latestGiftId = $afterGiftId;
        foreach ($gifts as $g) {
            if ($g['id'] > $latestGiftId) {
                $latestGiftId = $g['id'];
            }
        }

        $myCoins = $user ? (int) ($user->fresh()->coins ?? 0) : null;

        return response()->json([
            'status'         => true,
            'room_status'    => $roomStatus,
            'is_ended'       => $isEnded,
            'viewer_count'   => (int) ($room->viewer_count ?? $room->online_count ?? 0),
            'seats'          => $seats,
            'my_coins'       => $myCoins,
            'latest_gift_id' => $latestGiftId,
            'gifts'          => $gifts,
            'server_time'    => now()->timestamp,
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }
}
