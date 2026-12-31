<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LiveGiftSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public string $roomId,
        public array $payload
    ) {}

    public function broadcastOn(): array
    {
        return [
            new Channel('live-room.' . $this->roomId),
            new Channel('live-stream.' . $this->roomId),
            new Channel('stream.' . $this->roomId),
        ];
    }

    public function broadcastAs(): string
    {
        return 'LiveGiftSent';
    }

    public function broadcastWith(): array
    {
        return $this->payload;
    }
}
