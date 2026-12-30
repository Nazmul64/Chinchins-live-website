<?php

namespace App\Modules\LiveGaming\Services;

use App\Modules\LiveGaming\Events\LiveGamingBroadcastEvent;
use App\Modules\LiveGaming\Models\LiveGameEvent;
use App\Modules\LiveGaming\Models\LiveGamePermission;
use App\Modules\LiveGaming\Models\LiveGamePlayer;
use App\Modules\LiveGaming\Models\LiveGameSession;

class GamingSessionService
{
    public const SEAT_COLORS = ['red', 'blue', 'yellow', 'green', 'purple', 'orange'];

    public function recordAndBroadcast(LiveGameSession $session, string $eventType, array $payload = [], ?int $userId = null): void
    {
        LiveGameEvent::create([
            'session_id'   => $session->id,
            'live_room_id' => $session->live_room_id,
            'user_id'      => $userId,
            'event_type'   => $eventType,
            'payload'      => $payload,
        ]);

        try {
            broadcast(new LiveGamingBroadcastEvent(
                $session->live_room_id,
                $session->id,
                $eventType,
                $payload,
                $userId
            ));
        } catch (\Throwable $e) {
            // Non-fatal if Reverb daemon is offline locally
        }
    }

    public function assignSeat(LiveGameSession $session, int $userId, string $role = 'guest_player', ?int $preferredSeat = null): LiveGamePlayer
    {
        $existing = LiveGamePlayer::where('session_id', $session->id)->where('user_id', $userId)->first();
        if ($existing) {
            $existing->update([
                'player_status' => 'joined',
                'is_connected'  => true,
                'left_at'       => null,
            ]);
            return $existing->fresh(['user']);
        }

        $takenSeats = LiveGamePlayer::where('session_id', $session->id)
            ->whereNotIn('player_status', ['left', 'kicked'])
            ->pluck('seat_number')
            ->all();

        $seat = $preferredSeat && !in_array($preferredSeat, $takenSeats, true) ? $preferredSeat : null;
        if (!$seat) {
            for ($s = 1; $s <= $session->max_players; $s++) {
                if (!in_array($s, $takenSeats, true)) {
                    $seat = $s;
                    break;
                }
            }
        }

        if (!$seat) {
            abort(422, 'All player seats are currently full.');
        }

        $player = LiveGamePlayer::create([
            'session_id'        => $session->id,
            'user_id'           => $userId,
            'seat_number'       => $seat,
            'player_role'       => $role,
            'player_status'     => 'joined',
            'player_color'      => self::SEAT_COLORS[($seat - 1) % count(self::SEAT_COLORS)],
            'is_ready'          => $role === 'host',
            'is_connected'      => true,
            'is_muted'          => false,
            'is_camera_enabled' => $role === 'host',
            'joined_at'         => now(),
        ]);

        LiveGamePermission::updateOrCreate(
            ['session_id' => $session->id, 'user_id' => $userId],
            [
                'can_play'          => true,
                'can_speak'         => true,
                'can_publish_video' => true,
                'can_send_gift'     => true,
                'can_chat'          => true,
                'can_invite'        => $role === 'host',
            ]
        );

        $this->syncPlayerCount($session);

        return $player->load('user');
    }

    public function syncPlayerCount(LiveGameSession $session): void
    {
        $count = LiveGamePlayer::where('session_id', $session->id)
            ->whereNotIn('player_status', ['left', 'kicked'])
            ->count();
        $session->update(['current_players' => $count]);
    }

    public function formatSessionPayload(LiveGameSession $session): array
    {
        $session->loadMissing(['game', 'host', 'players.user', 'result']);
        $players = $session->players
            ->whereNotIn('player_status', ['left', 'kicked'])
            ->values()
            ->map(fn (LiveGamePlayer $p) => $p->toPlayerPayload())
            ->all();

        $launchUrl = $session->game?->effective_launch_url ?? url('/games/play/' . $session->game_type);
        $playersQuery = urlencode(json_encode(array_map(fn ($p) => [
            'id'     => $p['user_id'],
            'name'   => $p['name'],
            'avatar' => $p['avatar'],
            'color'  => $p['player_color'],
        ], $players)));

        $sep = str_contains($launchUrl, '?') ? '&' : '?';
        $embeddedUrl = "{$launchUrl}{$sep}embedded=1&session_uid={$session->session_uid}&players={$playersQuery}";

        return [
            'id'              => $session->id,
            'session_uid'     => $session->session_uid,
            'live_room_id'    => $session->live_room_id,
            'game_id'         => $session->game_id,
            'game_type'       => $session->game_type,
            'game_name'       => $session->game?->name ?? ucfirst(str_replace('-', ' ', $session->game_type)),
            'game_mode'       => $session->game_mode,
            'session_status'  => $session->session_status,
            'host_id'         => $session->host_id,
            'host_is_playing' => $session->host_is_playing,
            'max_players'     => $session->max_players,
            'current_players' => count($players),
            'rtc_provider'    => $session->rtc_provider,
            'rtc_room_name'   => $session->rtc_room_name,
            'launch_url'      => $embeddedUrl,
            'players'         => $players,
            'result'          => $session->result,
            'started_at'      => $session->started_at?->toIso8601String(),
            'finished_at'     => $session->finished_at?->toIso8601String(),
        ];
    }
}
