<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class UserAvailabilityUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public int $userId;
    public string $eventName;
    public bool $isOnline;
    public string $availability;
    public array $userPayload;

    /**
     * @param string $eventName One of: user.online, user.offline, user.available, user.busy
     */
    public function __construct(User $user, string $eventName, bool $isOnline, string $availability)
    {
        $this->userId = (int) $user->id;
        $this->eventName = $eventName;
        $this->isOnline = $isOnline;
        $this->availability = $availability;

        $this->userPayload = [
            'id'           => (int) $user->id,
            'account_id'   => (string) ($user->account_id ?? $user->id),
            'name'         => (string) ($user->display_name ?: $user->name ?: 'User'),
            'avatar_url'   => $user->avatar_url,
            'country'      => (string) ($user->country ?: 'Global'),
            'country_flag' => (string) ($user->country_flag ?: ''),
            'age'          => $user->age ? (int) $user->age : null,
            'gender'       => $user->gender ? strtolower((string) $user->gender) : null,
            'is_online'    => $isOnline,
            'availability' => $availability,
            'last_seen'    => now()->toIso8601String(),
        ];
    }

    public function broadcastOn(): array
    {
        return [
            new Channel('random-discovery'),
            new PrivateChannel('user.' . $this->userId),
            new Channel('user.' . $this->userId),
        ];
    }

    public function broadcastAs(): string
    {
        return $this->eventName;
    }

    public function broadcastWith(): array
    {
        return [
            'event'        => $this->eventName,
            'user_id'      => $this->userId,
            'is_online'    => $this->isOnline,
            'availability' => $this->availability,
            'user'         => $this->userPayload,
            'timestamp'    => now()->toIso8601String(),
        ];
    }
}
