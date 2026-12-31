<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class LiveSyncService
{
    public const CACHE_KEY = 'chinchins_live_sync_versions_v1';

    public const DOMAINS = [
        'global',
        'profile_ui',
        'coin_packages',
        'gifts',
        'gift_ticker',
        'payment_methods',
        'svip',
        'leaderboard',
        'badges',
        'games',
        'hosts',
        'resellers',
        'bag_items',
        'vip_cards',
        'rewards',
        'wallet',
    ];

    /**
     * Get all current domain version timestamps.
     */
    public static function versions(): array
    {
        $versions = Cache::get(self::CACHE_KEY, []);
        if (!is_array($versions)) {
            $versions = [];
        }
        $now = 1;
        foreach (self::DOMAINS as $domain) {
            if (!isset($versions[$domain])) {
                $versions[$domain] = $now;
            }
        }
        return $versions;
    }

    /**
     * Bump one or more domain versions and invalidate related API caches.
     */
    public static function bump(string|array $domains): array
    {
        $list = is_array($domains) ? $domains : [$domains];
        $versions = self::versions();
        $ts = (int) round(microtime(true) * 1000);

        $versions['global'] = $ts;
        foreach ($list as $domain) {
            if (is_string($domain) && $domain !== '') {
                $versions[$domain] = $ts;
            }
        }

        Cache::forever(self::CACHE_KEY, $versions);

        // Proactively flush related API caches so Flutter immediately receives fresh DB rows
        foreach ($list as $domain) {
            switch ($domain) {
                case 'coin_packages':
                    Cache::forget('api_coin_packages_catalog');
                    Cache::forget('api_payment_options_list');
                    break;
                case 'payment_methods':
                    Cache::forget('api_payment_methods_active');
                    Cache::forget('api_payment_gateways_active');
                    Cache::forget('api_payment_options_list');
                    break;
                case 'gifts':
                    Cache::forget('api_gifts_catalog');
                    Cache::forget('api_gift_categories');
                    break;
                case 'games':
                    Cache::forget('api_games_list');
                    Cache::forget('api_games_catalog');
                    break;
                case 'profile_ui':
                    Cache::forget('api_customer_profile_icons');
                    break;
            }
        }

        return $versions;
    }
}
