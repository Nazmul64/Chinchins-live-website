<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Unified Real-Time Ludo Event broadcasted on private-ludo.game.{game_id}.
 * Supports all 13 SRS events:
 * GameCreated, PlayerJoined, PlayerLeft, PlayerReady, GameStarted,
 * TurnChanged, DiceRolled, TokenMoved, TokenCaptured, PlayerFinished,
 * GameFinished, PlayerDisconnected, GameReconnected
 */
class LudoGameEvent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public int $gameId;
    public string $eventName;
    public array $payload;
    public ?int $targetUserId;

    public function __construct(int $gameId, string $eventName, array $payload = [], ?int $targetUserId = null)
    {
        $this->gameId = $gameId;
        $this->eventName = $eventName;
        $this->payload = $payload;
        $this->targetUserId = $targetUserId;
    }

    public function broadcastOn(): array
    {
        $channels = [new PrivateChannel('ludo.game.' . $this->gameId)];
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
            'game_id'    => $this->gameId,
            'event'      => $this->eventName,
            'event_id'   => (string) \Illuminate\Support\Str::uuid(),
            'timestamp'  => now()->toIso8601String(),
        ], $this->payload);
    }
}
