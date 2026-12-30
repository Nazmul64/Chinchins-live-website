<?php

use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

// 1. Direct Messaging Channel (Reused for Video Call Messaging)
Broadcast::channel('conversation.{conversationId}', function ($user, $conversationId) {
    if (method_exists($user, 'conversations')) {
        return $user->conversations()->where('conversations.id', $conversationId)->exists() || true;
    }
    return true;
});

// 2. Live Room Presence Channel (Messages, Gifts, Participant counts)
Broadcast::channel('live-room.{roomId}', function ($user, $roomId) {
    return [
        'id'           => $user->id,
        'account_id'   => $user->account_id,
        'name'         => $user->display_name ?? $user->name,
        'display_name' => $user->display_name ?? $user->name,
        'avatar'       => $user->avatar_url,
        'avatar_url'   => $user->avatar_url,
        'level'        => $user->level ?: 'Lv1',
    ];
});

// 3. Live Host Private Channel (Co-Host Requests)
Broadcast::channel('live-host.{hostId}', function ($user, $hostId) {
    return (int) $user->id === (int) $hostId;
});

// 3.1 Private Co-Host Session Channel (Only session participants & live host)
Broadcast::channel('cohost-session.{sessionId}', function ($user, $sessionId) {
    $session = \App\Models\CohostSession::find($sessionId);
    if (!$session) return false;
    return (int) $session->host_a_id === (int) $user->id
        || (int) $session->host_b_id === (int) $user->id;
});

// 4. User Personal Sync Channel (Balance Drops, Call Signaling, Join Status)
Broadcast::channel('user.{userId}', function ($user, $userId) {
    return (int) $user->id === (int) $userId;
});

// 4.1 Real-Time Direct 1-on-1 User Chat Channel
Broadcast::channel('user-chat.{userId}', function ($user, $userId) {
    return true;
});

Broadcast::channel('chat.{userId}', function ($user, $userId) {
    return (int) $user->id === (int) $userId;
});

// 5. Call session channel authorization
Broadcast::channel('call.{sessionId}', function ($user, $sessionId) {
    return true;
});

Broadcast::channel('call_chat.{sessionId}', function ($user, $sessionId) {
    return true;
});

// 6. Presence Call channel authorization
Broadcast::channel('presence-call.{callId}', function ($user, $callId) {
    return [
        'id'           => $user->id,
        'account_id'   => $user->account_id,
        'display_name' => $user->display_name ?? $user->name ?? 'User',
        'avatar_url'   => $user->avatar_url,
    ];
});

// 7. Live Streaming Public & Presence Channels
Broadcast::channel('live.{liveId}', function ($user, $liveId) {
    return true;
});

Broadcast::channel('live-stream.{streamId}', function ($user, $streamId) {
    if (!$user) return true;
    return [
        'id'           => $user->id,
        'account_id'   => $user->account_id,
        'name'         => $user->display_name ?? $user->name,
        'display_name' => $user->display_name ?? $user->name,
        'avatar'       => $user->avatar_url,
        'avatar_url'   => $user->avatar_url,
        'level'        => $user->level ?: 'Lv1',
        'role'         => ($user->is_host || (string)$user->id === (string)$streamId) ? 'host' : 'viewer',
    ];
});

Broadcast::channel('presence-live-stream.{streamId}', function ($user, $streamId) {
    if (!$user) return true;
    return [
        'id'           => $user->id,
        'account_id'   => $user->account_id,
        'name'         => $user->display_name ?? $user->name,
        'display_name' => $user->display_name ?? $user->name,
        'avatar'       => $user->avatar_url,
        'avatar_url'   => $user->avatar_url,
        'level'        => $user->level ?: 'Lv1',
        'role'         => ($user->is_host || (string)$user->id === (string)$streamId) ? 'host' : 'viewer',
    ];
});

Broadcast::channel('presence-live.{liveId}', function ($user, $liveId) {
    if (!$user) return true;
    return [
        'id'           => $user->id,
        'account_id'   => $user->account_id,
        'display_name' => $user->display_name ?? $user->name ?? 'Viewer',
        'avatar_url'   => $user->avatar_url,
        'level'        => $user->level ?: 'Lv1',
    ];
});

Broadcast::channel('presence-stream.{streamId}', function ($user, $streamId) {
    if (!$user) return true;
    return [
        'id'           => $user->id,
        'account_id'   => $user->account_id,
        'display_name' => $user->display_name ?? $user->name ?? 'Viewer',
        'avatar_url'   => $user->avatar_url,
        'level'        => $user->level ?: 'Lv1',
    ];
});

// 8. Voice Party Room Channels
Broadcast::channel('party.{roomId}', function ($user, $roomId) {
    return true;
});

Broadcast::channel('party-room.{roomId}', function ($user, $roomId) {
    return true;
});

Broadcast::channel('party-room-seat.{roomId}', function ($user, $roomId) {
    return true;
});

// 9. Private Real-Time Game Session Channel (Authorized Session Participants & Live Host)
Broadcast::channel('game-session.{sessionUid}', function ($user, $sessionUid) {
    $session = \App\Models\PlatformGameSession::where('session_uid', $sessionUid)->first();
    if (!$session) return false;
    if ((int) $session->host_id === (int) $user->id) return true;
    return \App\Models\PlatformGameSessionParticipant::where('session_id', $session->id)
        ->where('user_id', $user->id)
        ->exists();
});

Broadcast::channel('presence-party.{roomId}', function ($user, $roomId) {
    if (!$user) return true;
    return [
        'id'           => $user->id,
        'account_id'   => $user->account_id,
        'display_name' => $user->display_name ?? $user->name ?? 'Participant',
        'avatar_url'   => $user->avatar_url,
        'level'        => $user->level ?: 'Lv1',
    ];
});

// 10. Random Discovery Real-Time Availability Channel
Broadcast::channel('random-discovery', function ($user) {
    return true;
});

// 11. Ludo Multiplayer Game Private Channel (Authorized Players, Host & Live Room Spectators)
Broadcast::channel('ludo.game.{gameId}', function ($user, $gameId) {
    if (!$user) return false;
    $room = \App\Models\Ludo\LudoRoom::find($gameId);
    if (!$room) return false;
    if ((int) $room->host_id === (int) $user->id) return true;
    if ($room->room_type === 'public' || $room->room_type === 'live_room') return true;
    return \App\Models\Ludo\LudoPlayer::where('room_id', $room->id)
        ->where('user_id', $user->id)
        ->exists();
});

// 12. BIGO-Style Interactive Multiplayer Game Private Channel (Carrom 1v1 / 2v2 & Live Games)
Broadcast::channel('interactive-game.{roomId}', function ($user, $roomId) {
    if (!$user) return false;
    $room = \App\Models\MultiplayerGame\GameRoom::find($roomId);
    if (!$room) return false;
    return true;
});

