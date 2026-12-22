<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class GameSessionBroadcastEvent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public string $eventName;
    public string $sessionUid;
    public ?string $liveRoomId;
    public array $payload;

    public function __construct(string $eventName, string $sessionUid, ?string $liveRoomId, array $payload = [])
    {
        $this->eventName  = $eventName;
        $this->sessionUid = $sessionUid;
        $this->liveRoomId = $liveRoomId;
        $this->payload    = $payload;
    }

    public function broadcastOn(): array
    {
        $channels = [
            new PrivateChannel('game-session.' . $this->sessionUid),
        ];

        if (!empty($this->liveRoomId)) {
            $channels[] = new PresenceChannel('live-room.' . $this->liveRoomId);
            $channels[] = new Channel('live.' . $this->liveRoomId);
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return $this->eventName;
    }

    public function broadcastWith(): array
    {
        return array_merge([
            'event'        => $this->eventName,
            'session_uid'  => $this->sessionUid,
            'live_room_id' => $this->liveRoomId,
            'timestamp'    => now()->toIso8601String(),
        ], $this->payload);
    }
}
