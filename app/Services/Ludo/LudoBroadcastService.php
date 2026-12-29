<?php

namespace App\Services\Ludo;

use App\Events\LudoGameEvent;
use Illuminate\Support\Facades\Log;

class LudoBroadcastService
{
    public function emit(int $roomId, string $eventName, array $payload = [], ?int $targetUserId = null): void
    {
        try {
            broadcast(new LudoGameEvent($roomId, $eventName, $payload, $targetUserId));
        } catch (\Throwable $e) {
            Log::warning("[LudoBroadcast] {$eventName} on room {$roomId} skipped: " . $e->getMessage());
        }
    }
}
