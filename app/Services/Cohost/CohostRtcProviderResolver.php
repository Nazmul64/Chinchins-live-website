<?php

namespace App\Services\Cohost;

use App\Models\LiveStream;
use App\Models\User;
use App\Services\AgoraTokenBuilder;
use App\Services\Calling\CallingManager;
use App\Services\LiveKitService;
use Illuminate\Support\Facades\Schema;

/**
 * Centralized RTC Provider Resolver for Co-host / VS Live Streaming.
 *
 * Guarantees:
 * - Reuses the exact RTC provider (livekit | agora) of the existing LiveStream session.
 * - Never mixes LiveKit and Agora within the same Co-host session.
 * - Generates secure server-side tokens using the existing LiveKitService / AgoraTokenBuilder.
 */
class CohostRtcProviderResolver
{
    public function __construct(
        protected CallingManager $callingManager
    ) {}

    /**
     * Detect the authoritative RTC provider for an existing live session.
     */
    public function resolveProvider(LiveStream $liveStream): string
    {
        if (Schema::hasColumn('live_streams', 'rtc_provider') && !empty($liveStream->rtc_provider)) {
            $p = strtolower(trim((string) $liveStream->rtc_provider));
            if (in_array($p, ['livekit', 'agora'], true)) {
                return $p;
            }
        }

        // Fall back to the platform's active CallingManager driver
        $activeDriver = strtolower((string) $this->callingManager->getActiveDriverName());
        if (str_contains($activeDriver, 'agora')) {
            return 'agora';
        }
        if (str_contains($activeDriver, 'livekit')) {
            return 'livekit';
        }

        // If the live stream has an Agora token stored and LiveKit isn't forced, use Agora; otherwise LiveKit
        return !empty($liveStream->agora_token) ? 'agora' : 'livekit';
    }

    /**
     * Generate publisher RTC credentials for a Co-host participant in the resolved provider & room.
     */
    public function generateCredentials(LiveStream $liveStream, User $participant, ?string $forcedProvider = null): array
    {
        $provider = $forcedProvider ?: $this->resolveProvider($liveStream);
        $roomName = (string) $liveStream->channel_name;

        if ($provider === 'agora') {
            $appId = (string) config('services.agora.app_id', env('AGORA_APP_ID', '055d57db64394a149625cd4efbb0ebfc'));
            $appCert = (string) config('services.agora.app_certificate', env('AGORA_APP_CERTIFICATE', ''));
            $uid = (int) $participant->id;

            $token = AgoraTokenBuilder::buildTokenWithUid(
                $appId,
                $appCert,
                $roomName,
                $uid,
                AgoraTokenBuilder::ROLE_PUBLISHER,
                time() + 86400
            );

            return [
                'rtc_provider' => 'agora',
                'channel_name' => $roomName,
                'room_name'    => $roomName,
                'token'        => $token,
                'agora_token'  => $token,
                'agora_app_id' => $appId,
                'uid'          => $uid,
                'role'         => 'publisher',
            ];
        }

        // Default: LiveKit publisher token in the exact same room
        $livekitUrl = (string) config('services.livekit.url', env('LIVEKIT_URL', 'wss://chinchins.live/livekit'));
        $token = LiveKitService::generateFastToken($participant, $roomName, true);

        return [
            'rtc_provider'  => 'livekit',
            'channel_name'  => $roomName,
            'room_name'     => $roomName,
            'token'         => $token,
            'livekit_token' => $token,
            'livekit_url'   => $livekitUrl,
            'identity'      => (string) $participant->id,
            'role'          => 'publisher',
        ];
    }
}
