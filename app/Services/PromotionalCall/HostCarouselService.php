<?php

namespace App\Services\PromotionalCall;

use App\Events\SmartCallRealtimeEvent;
use App\Models\HostCarouselItem;
use App\Models\PromotionalCallSetting;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

/**
 * MODULE 7: Host Promotional Carousel Service
 * Provides dynamic, Admin-controlled Host promotional cards displayed behind the In-Call Recharge Popup.
 * Strictly separate from the active Call Session Host (never switches or replaces the connected Host).
 */
class HostCarouselService
{
    public function getCarouselPayload(?int $campaignId = null, ?int $excludeHostId = null): array
    {
        $settings = PromotionalCallSetting::current();
        if (!$settings->carousel_enabled) {
            return [
                'enabled' => false,
                'auto_slide' => false,
                'slide_duration_ms' => (int) ($settings->carousel_slide_duration_ms ?: 3500),
                'animation_type' => (string) ($settings->carousel_animation_type ?: 'fade'),
                'items' => [],
            ];
        }

        $maxHosts = max(1, (int) ($settings->carousel_max_hosts ?: 10));

        $query = HostCarouselItem::active()
            ->with('host:id,name,avatar,is_verified,is_online');

        if ($campaignId) {
            $query->where(function ($q) use ($campaignId) {
                $q->whereNull('campaign_id')->orWhere('campaign_id', $campaignId);
            });
        }

        if ($excludeHostId) {
            $query->where('host_id', '!=', $excludeHostId);
        }

        $configured = $query->limit($maxHosts)->get();

        $items = $configured->map(function (HostCarouselItem $item) {
            $host = $item->host;
            $img = $item->profile_image ?: ($host?->avatar ?? null);
            return [
                'id' => $item->id,
                'host_id' => $item->host_id,
                'host_name' => $host?->name ?? ('Host #' . $item->host_id),
                'profile_image' => $img,
                'is_verified' => (bool) ($host?->is_verified ?? false),
                'is_online' => (bool) ($host?->is_online ?? true),
                'promotional_message' => $item->promotional_message ?: 'Recharge & keep talking!',
                'campaign_id' => $item->campaign_id,
                'display_priority' => (int) $item->display_priority,
                'status' => $item->status,
            ];
        })->filter(fn ($i) => !empty($i['profile_image']))->values()->all();

        // Fallback to active online hosts from database if Admin hasn't manually pinned carousel rows yet
        if (empty($items)) {
            $hostQuery = User::query()
                ->whereNotNull('avatar')
                ->where('avatar', '!=', '');
            if ($excludeHostId) {
                $hostQuery->where('id', '!=', $excludeHostId);
            }
            if (Schema::hasColumn('users', 'role')) {
                $hostQuery->where(function ($q) {
                    $q->where('role', 'host')->orWhereNull('role');
                });
            }
            if (Schema::hasColumn('users', 'is_online')) {
                $hostQuery->orderByDesc('is_online');
            }

            $items = $hostQuery->orderByDesc('id')->limit($maxHosts)->get()->map(function (User $u, int $idx) {
                return [
                    'id' => $idx + 1,
                    'host_id' => $u->id,
                    'host_name' => $u->name ?? ('Host #' . $u->id),
                    'profile_image' => $u->avatar,
                    'is_verified' => (bool) ($u->is_verified ?? false),
                    'is_online' => (bool) ($u->is_online ?? true),
                    'promotional_message' => 'Recharge & continue your live video call!',
                    'campaign_id' => null,
                    'display_priority' => 10 - $idx,
                    'status' => 'active',
                ];
            })->values()->all();
        }

        return [
            'enabled' => true,
            'auto_slide' => (bool) $settings->carousel_auto_slide,
            'slide_duration_ms' => max(1200, (int) ($settings->carousel_slide_duration_ms ?: 3500)),
            'animation_type' => (string) ($settings->carousel_animation_type ?: 'fade'),
            'items' => $items,
        ];
    }

    public function broadcastUpdated(string $action = 'updated'): void
    {
        broadcast(new SmartCallRealtimeEvent('HostCarouselUpdated', [
            'action' => $action,
        ], ['promotional.campaigns']));
    }
}
