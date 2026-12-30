<?php

namespace App\Modules\LiveGaming\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LiveGamingBroadcastEvent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public string $liveRoomId,
        public int $sessionId,
        public string $eventType,
        public array $payload = [],
        public ?int $userId = null
    ) {}

    public function broadcastOn(): array
    {
        return [
            new Channel('live-room.' . $this->liveRoomId),
            new Channel('live-gaming.session.' . $this->sessionId),
        ];
    }

    public function broadcastAs(): string
    {
        return $this->eventType;
    }

    public function broadcastWith(): array
    {
        return [
            'live_room_id' => $this->liveRoomId,
            'session_id'   => $this->sessionId,
            'user_id'      => $this->userId,
            'event_type'   => $this->eventType,
            'payload'      => $this->payload,
            'timestamp'    => now()->toIso8601String(),
        ];
    }
}
