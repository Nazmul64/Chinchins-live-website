<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Unified Laravel Reverb real-time broadcaster for Smart Host Calling,
 * Platform-Sponsored Free Trial, Billing, Host Snapshots & Admin Campaign updates.
 *
 * Supported event names:
 * - UserOnline, UserOffline, UserAvailable, HostAvailable
 * - HostRandomCallRequested, IncomingCallReceived, CallAccepted, CallRejected
 * - FreeTrialAssigned, FreeTrialStarted, FreeTrialEnded
 * - PaidCallStarted, InsufficientBalance, CallEnded
 * - HostSnapshotCreated, ChatMessageReceived, PromotionalCampaignUpdated
 */
class SmartCallRealtimeEvent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public string $eventName;
    public array $payload;
    public array $channels;

    public function __construct(string $eventName, array $payload, array $channelNames)
    {
        $this->eventName = $eventName;
        $this->payload = array_merge($payload, [
            'event' => $eventName,
            'timestamp' => now()->toIso8601String(),
        ]);
        $this->channels = $channelNames;
    }

    public function broadcastOn(): array
    {
        return array_map(fn (string $name) => new Channel($name), $this->channels);
    }

    public function broadcastAs(): string
    {
        return $this->eventName;
    }

    public function broadcastWith(): array
    {
        return $this->payload;
    }
}
