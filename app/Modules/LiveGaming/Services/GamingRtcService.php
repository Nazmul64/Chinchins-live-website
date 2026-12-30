<?php

namespace App\Modules\LiveGaming\Services;

use App\Models\LiveStream;
use App\Models\User;
use App\Modules\LiveGaming\Models\LiveGamePermission;
use App\Modules\LiveGaming\Models\LiveGameSession;
use App\Services\AgoraTokenBuilder;
use App\Services\Cohost\CohostRtcProviderResolver;
use App\Services\LiveKitService;

/**
 * Reuses the existing Live Room's Agora / LiveKit RTC channel without creating duplicate voice rooms.
 * Host & Guest Players receive audio/video publish permission; Viewers remain subscribe-only.
 */
class GamingRtcService
{
    public function __construct(
        protected CohostRtcProviderResolver $resolver
    ) {}

    public function resolveRoomProvider(string $liveRoomId): array
    {
        $stream = LiveStream::where('channel_name', $liveRoomId)
            ->orWhere('id', is_numeric($liveRoomId) ? (int) $liveRoomId : 0)
            ->latest('id')
            ->first();

        if ($stream) {
            return [
                'provider'  => $this->resolver->resolveProvider($stream),
                'room_name' => (string) $stream->channel_name,
                'stream'    => $stream,
            ];
        }

        return [
            'provider'  => config('services.agora.app_id') ? 'agora' : 'livekit',
            'room_name' => $liveRoomId,
            'stream'    => null,
        ];
    }

    public function generateTokenForUser(LiveGameSession $session, User $user): array
    {
        $perm = LiveGamePermission::where('session_id', $session->id)
            ->where('user_id', $user->id)
            ->first();

        $isHost = (int) $session->host_id === (int) $user->id;
        $canSpeak = $isHost || (bool) ($perm?->can_speak ?? false);
        $canVideo = $isHost || (bool) ($perm?->can_publish_video ?? false);
        $canPublish = $canSpeak || $canVideo;

        $provider = $session->rtc_provider ?: 'agora';
        $roomName = $session->rtc_room_name ?: $session->live_room_id;

        if ($provider === 'agora') {
            $appId = (string) config('services.agora.app_id', env('AGORA_APP_ID', '055d57db64394a149625cd4efbb0ebfc'));
            $appCert = (string) config('services.agora.app_certificate', env('AGORA_APP_CERTIFICATE', ''));
            $role = $canPublish ? AgoraTokenBuilder::ROLE_PUBLISHER : AgoraTokenBuilder::ROLE_SUBSCRIBER;
            $token = AgoraTokenBuilder::buildTokenWithUid($appId, $appCert, $roomName, (int) $user->id, $role, time() + 86400);

            return [
                'provider'             => 'agora',
                'room_name'            => $roomName,
                'participant_identity' => 'user-' . $user->id,
                'uid'                  => (int) $user->id,
                'app_id'               => $appId,
                'permissions'          => [
                    'can_publish_audio' => $canSpeak,
                    'can_publish_video' => $canVideo,
                    'can_subscribe'     => true,
                ],
                'token'                => $token,
            ];
        }

        $livekitUrl = (string) config('services.livekit.url', env('LIVEKIT_URL', 'wss://chinchins.live/livekit'));
        $token = LiveKitService::generateFastToken($user, $roomName, $canPublish);

        return [
            'provider'             => 'livekit',
            'room_name'            => $roomName,
            'livekit_url'          => $livekitUrl,
            'participant_identity' => 'user-' . $user->id,
            'permissions'          => [
                'can_publish_audio' => $canSpeak,
                'can_publish_video' => $canVideo,
                'can_subscribe'     => true,
            ],
            'token'                => $token,
        ];
    }
}
