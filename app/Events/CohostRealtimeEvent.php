<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Unified Laravel Reverb Realtime Event for the Co-host / VS Live Streaming System.
 *
 * Broadcasts application-level events ONLY (never video/audio) over authenticated
 * private channels:
 * - private-live-room.{roomId}
 * - private-cohost-session.{sessionId}
 * - private-user.{userId} (for direct invitations/notifications)
 *
 * Includes a unique `event_id` (UUID) for client-side idempotency protection.
 */
class CohostRealtimeEvent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public string $eventName,
        public string $eventId,
        public array $data,
        public ?int $liveRoomId = null,
        public ?int $sessionId = null,
        public array $targetUserIds = []
    ) {}

    public function broadcastOn(): array
    {
        $channels = [];

        if ($this->liveRoomId) {
            $channels[] = new PrivateChannel("live-room.{$this->liveRoomId}");
        }
        if ($this->sessionId) {
            $channels[] = new PrivateChannel("cohost-session.{$this->sessionId}");
        }
        foreach (array_unique(array_filter($this->targetUserIds)) as $uid) {
            $channels[] = new PrivateChannel("user.{$uid}");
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
            'event_id'   => $this->eventId,
            'event_name' => $this->eventName,
            'timestamp'  => now()->toIso8601String(),
        ], $this->data);
    }
}
