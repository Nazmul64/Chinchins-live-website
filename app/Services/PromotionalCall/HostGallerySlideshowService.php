<?php

namespace App\Services\PromotionalCall;

use App\Models\CallSession;
use App\Models\PromotionalCallSetting;
use App\Models\User;

/**
 * Host Gallery Background Slideshow Service (Correction Spec)
 * Single source of truth: ONLY the existing Profile Gallery (`gallery_image_urls`)
 * of the SAME Host participating in the active Call Session (`current_call.host_id`).
 *
 * Strictly NEVER returns other Hosts' images, random user images, or separate promotional images.
 */
class HostGallerySlideshowService
{
    /**
     * Resolve and validate the active Call Session's Host ID and return ONLY that Host's existing Gallery Images.
     */
    public function getHostGalleryForCall(User $authUser, int $requestedHostId, ?int $callSessionId = null): array
    {
        $resolvedHostId = $requestedHostId;

        // If call_session_id is provided, strictly enforce that authUser is a participant
        // and resolve the Host ID directly from the active CallSession (prevent client substitution).
        if ($callSessionId !== null && $callSessionId > 0) {
            $session = CallSession::find($callSessionId);
            if (!$session) {
                return [
                    'success' => false,
                    'code' => 404,
                    'message' => 'Call session not found.',
                ];
            }

            $uid = (int) $authUser->id;
            if ($uid !== (int) $session->caller_id && $uid !== (int) $session->receiver_id) {
                return [
                    'success' => false,
                    'code' => 403,
                    'message' => 'Unauthorized access to this call session.',
                ];
            }

            $sessionHostId = $session->is_host_initiated ? (int) $session->caller_id : (int) $session->receiver_id;
            if ($requestedHostId > 0 && $requestedHostId !== $sessionHostId) {
                // Always enforce the actual Host of the active CallSession
                $resolvedHostId = $sessionHostId;
            } else {
                $resolvedHostId = $sessionHostId;
            }
        }

        $host = User::find($resolvedHostId);
        if (!$host) {
            return [
                'success' => false,
                'code' => 404,
                'message' => 'Host not found.',
            ];
        }

        $settings = PromotionalCallSetting::current();
        $maxImages = max(1, (int) ($settings->carousel_max_hosts ?: 10));

        // Pull directly from existing Host Profile Gallery (single source of truth)
        $rawGallery = $host->gallery_image_urls ?? $host->gallery_images ?? [];
        if (is_string($rawGallery)) {
            $decoded = json_decode($rawGallery, true);
            $rawGallery = is_array($decoded) ? $decoded : [];
        }

        $images = collect(is_array($rawGallery) ? $rawGallery : [])
            ->filter(fn ($u) => is_string($u) && trim($u) !== '')
            ->map(fn ($u) => trim($u))
            ->unique()
            ->take($maxImages)
            ->values()
            ->all();

        // Fallback to Host's own existing Profile Image if no gallery images exist
        if (empty($images)) {
            $avatarUrl = $host->avatar_url ?? $host->avatar ?? $host->profile_photo ?? null;
            if (is_string($avatarUrl) && trim($avatarUrl) !== '') {
                $images = [trim($avatarUrl)];
            }
        }

        return [
            'success' => true,
            'code' => 200,
            'data' => [
                'host_id' => $host->id,
                'host_name' => $host->name ?? ('Host #' . $host->id),
                'call_session_id' => $callSessionId,
                'enabled' => (bool) ($settings->carousel_enabled ?? true),
                'auto_slide' => (bool) ($settings->carousel_auto_slide ?? true) && count($images) > 1,
                'loop' => true,
                'slide_duration_ms' => max(1500, (int) ($settings->carousel_slide_duration_ms ?: 3500)),
                'animation_type' => (string) ($settings->carousel_animation_type ?: 'fade'),
                'overlay_opacity' => 0.55,
                'max_images' => $maxImages,
                'images' => $images,
            ],
        ];
    }
}
