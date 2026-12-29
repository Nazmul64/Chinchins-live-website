<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CallMissed implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public int $callId;
    public int $callerId;
    public int $receiverId;
    public string $roomId;
    public string $reason;

    public function __construct(int $callId, int $callerId, int $receiverId, string $roomId = '', string $reason = 'timeout')
    {
        $this->callId = $callId;
        $this->callerId = $callerId;
        $this->receiverId = $receiverId;
        $this->roomId = $roomId;
        $this->reason = $reason;
    }

    public function broadcastOn(): array
    {
        $channels = [];
        if ($this->callerId > 0) {
            $channels[] = new PrivateChannel('user.' . $this->callerId);
            $channels[] = new Channel('user.' . $this->callerId);
        }
        if ($this->receiverId > 0) {
            $channels[] = new PrivateChannel('user.' . $this->receiverId);
            $channels[] = new Channel('user.' . $this->receiverId);
        }
        if ($this->callId > 0) {
            $channels[] = new Channel('call.' . $this->callId);
        }
        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'call.missed';
    }

    public function broadcastWith(): array
    {
        return [
            'event'       => 'call.missed',
            'call_id'     => $this->callId,
            'id'          => $this->callId,
            'caller_id'   => $this->callerId,
            'receiver_id' => $this->receiverId,
            'room_id'     => $this->roomId,
            'status'      => 'missed',
            'reason'      => $this->reason,
            'timestamp'   => now()->toIso8601String(),
        ];
    }
}
