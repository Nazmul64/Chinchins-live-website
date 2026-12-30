<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Real-Time Multiplayer Event for BIGO-Style Interactive Games (Carrom 1v1 / 2v2 & future games).
 * Broadcasts all 14 SRS events on private-interactive-game.{room_id}:
 * game.created, game.started, player.invited, player.joined, player.left, player.ready,
 * turn.changed, shot.submitted, game.state.updated, score.updated, game.paused,
 * game.resumed, game.finished, game.cancelled
 */
class InteractiveGameEvent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public int $roomId;
    public string $eventName;
    public array $payload;
    public ?int $targetUserId;

    public function __construct(int $roomId, string $eventName, array $payload = [], ?int $targetUserId = null)
    {
        $this->roomId = $roomId;
        $this->eventName = $eventName;
        $this->payload = $payload;
        $this->targetUserId = $targetUserId;
    }

    public function broadcastOn(): array
    {
        $channels = [new PrivateChannel('interactive-game.' . $this->roomId)];
        if ($this->targetUserId) {
            $channels[] = new PrivateChannel('user.' . $this->targetUserId);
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
            'room_id'   => $this->roomId,
            'event'     => $this->eventName,
            'timestamp' => now()->toIso8601String(),
        ], $this->payload);
    }
}
