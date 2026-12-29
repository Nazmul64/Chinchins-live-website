<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CallSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'value',
        'group',
        'description',
    ];

    /**
     * Default call & revenue configuration.
     */
    public static function defaults(): array
    {
        return [
            'is_call_enabled' => '1',
            'is_free_call_enabled' => '1',
            'free_call_duration_seconds' => '16', // 16s default as per UI/Audio request
            'free_calls_per_user' => '1', // 1 free trial call per new user
            'video_call_rate_per_minute' => '100', // 100 coins / min
            'audio_call_rate_per_minute' => '100', // 100 coins / min
            'host_earning_percent' => '50.00', // 50% to host/female user
            'admin_commission_percent' => '50.00', // 50% to platform revenue
            'free_message_chances' => '2', // 2 free message chances during call
            'call_recharge_teaser_text' => 'I want to talk more with you. Recharge and call me back~',
            'call_top_badge_text' => 'VIDEO NOW! Sexy Girl request video chat!',
            'call_quick_messages' => json_encode([
                'Be my girlfriend',
                "Hi , what's up babe?",
                'Can we talk privately?',
                'You look so pretty! ❤️',
            ]),
            'incoming_ringtone_url' => 'https://assets.mixkit.co/active_storage/sfx/2874/2874-preview.mp3', // default incoming ringtone
            'outgoing_ringtone_url' => 'https://assets.mixkit.co/active_storage/sfx/1359/1359-preview.mp3', // default outgoing dial tone
            'in_call_promo_coins' => '7560',
            'in_call_promo_price_bdt' => '150.00',
            'in_call_promo_original_price_bdt' => '300.00',
            'in_call_promo_teaser' => 'I want to talk more with you. Recharge and call me back~',
            'in_call_promo_badge' => '50% OFF',
            'screenshot_protection_enabled' => '1',
            'screen_recording_protection_enabled' => '1',
            'camera_filters_enabled' => '1',
            'call_minimize_enabled' => '1',
            'debug_mode_enabled' => '0',
            // Random Discovery & Manual Video Call Settings
            'random_discovery_enabled' => '1',
            'video_call_enabled' => '1',
            'voice_call_enabled' => '1',
            'max_incoming_call_ring_time' => '45',
            'available_users_per_page' => '20',
            'random_sorting_enabled' => '1',
            'country_filter_enabled' => '1',
            'gender_filter_enabled' => '1',
            'min_profile_require_avatar' => '0',
            'min_profile_require_bio' => '0',
            'min_profile_require_age' => '0',
            'filter_blocked_banned_users' => '1',
            'include_offline_users_in_random_discovery' => '0',
        ];
    }

    const CACHE_KEY = 'call_settings_dictionary_v2';
    protected static ?array $_staticSettings = null;

    /**
     * Clear call settings cache.
     */
    public static function clearCache(): void
    {
        static::$_staticSettings = null;
        \Illuminate\Support\Facades\Cache::forget(static::CACHE_KEY);
        \Illuminate\Support\Facades\Cache::forget('app_global_bootstrap_config');
    }

    /**
     * Get all cached settings dictionary in 0 DB queries.
     */
    public static function getAllCached(): array
    {
        if (static::$_staticSettings !== null) {
            return static::$_staticSettings;
        }

        static::$_staticSettings = \Illuminate\Support\Facades\Cache::remember(
            static::CACHE_KEY,
            3600,
            function () {
                $defaults = static::defaults();
                try {
                    if (\Illuminate\Support\Facades\Schema::hasTable('call_settings')) {
                        $dbSettings = static::pluck('value', 'key')->toArray();
                        return array_merge($defaults, $dbSettings);
                    }
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('CallSetting: unable to read table call_settings: ' . $e->getMessage());
                }
                return $defaults;
            }
        );

        return static::$_staticSettings ?? static::defaults();
    }

    /**
     * Get setting value by key in 0 DB queries.
     */
    public static function get(string $key, $default = null)
    {
        $all = static::getAllCached();
        return $all[$key] ?? $default ?? (static::defaults()[$key] ?? null);
    }

    /**
     * Set setting value and invalidate cache.
     */
    public static function set(string $key, $value, ?string $description = null): ?self
    {
        try {
            if (!\Illuminate\Support\Facades\Schema::hasTable('call_settings')) {
                \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
            }

            $record = static::updateOrCreate(
                ['key' => $key],
                [
                    'value' => is_array($value) ? json_encode($value) : (string) $value,
                    'description' => $description,
                ]
            );

            static::clearCache();
            return $record;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error("CallSetting set failed for key '{$key}': " . $e->getMessage());
            return null;
        }
    }

    /**
     * Get all aggregated call configuration in 0 DB queries.
     */
    public static function getAllConfig(): array
    {
        $defaults = static::defaults();
        $merged = static::getAllCached();

        $hostPercent = (float) ($merged['host_earning_percent'] ?? 50.00);
        $adminPercent = (float) ($merged['admin_commission_percent'] ?? 50.00);
        $freeSecs = (int) ($merged['free_call_duration_seconds'] ?? 16);
        $videoRate = (int) ($merged['video_call_rate_per_minute'] ?? 1800);
        $audioRate = (int) ($merged['audio_call_rate_per_minute'] ?? 100);
        $freeMessages = (int) ($merged['free_message_chances'] ?? 2);

        $quickMessages = $merged['call_quick_messages'] ?? $defaults['call_quick_messages'];
        if (is_string($quickMessages)) {
            $decoded = json_decode($quickMessages, true);
            $quickMessages = is_array($decoded) ? $decoded : [
                'Be my girlfriend',
                "Hi , what's up babe?",
                'Can we talk privately?',
                'You look so pretty! ❤️',
            ];
        }

        $incomingRingtone = $merged['incoming_ringtone_url'] ?? $defaults['incoming_ringtone_url'];
        if ($incomingRingtone && !str_starts_with($incomingRingtone, 'http')) {
            $incomingRingtone = url(ltrim($incomingRingtone, '/'));
        }

        $outgoingRingtone = $merged['outgoing_ringtone_url'] ?? $defaults['outgoing_ringtone_url'];
        if ($outgoingRingtone && !str_starts_with($outgoingRingtone, 'http')) {
            $outgoingRingtone = url(ltrim($outgoingRingtone, '/'));
        }

        $promoCoins = (int) ($merged['in_call_promo_coins'] ?? 7560);
        $promoPrice = (float) ($merged['in_call_promo_price_bdt'] ?? 150.00);
        $promoOrigPrice = (float) ($merged['in_call_promo_original_price_bdt'] ?? 300.00);

        return [
            'is_call_enabled' => (bool) ($merged['is_call_enabled'] ?? '1'),
            'is_free_call_enabled' => (bool) ($merged['is_free_call_enabled'] ?? '1'),
            'free_call_duration_seconds' => $freeSecs,
            'free_calls_per_user' => (int) ($merged['free_calls_per_user'] ?? 1),
            'free_message_chances' => $freeMessages,
            'video_call_rate_per_minute' => $videoRate,
            'audio_call_rate_per_minute' => $audioRate,
            'host_earning_percent' => $hostPercent,
            'admin_commission_percent' => $adminPercent,
            'video_host_earning_per_min' => (int) round($videoRate * ($hostPercent / 100)),
            'video_admin_revenue_per_min' => (int) round($videoRate * ($adminPercent / 100)),
            'audio_host_earning_per_min' => (int) round($audioRate * ($hostPercent / 100)),
            'audio_admin_revenue_per_min' => (int) round($audioRate * ($adminPercent / 100)),
            'call_recharge_teaser_text' => $merged['call_recharge_teaser_text'] ?? "Girls are still eagerly waiting for your reply. Recharge and enjoy happy time with her now~",
            'call_top_badge_text' => $merged['call_top_badge_text'] ?? 'Continue Video Call',
            'call_quick_messages' => $quickMessages,
            'incoming_ringtone_url' => $incomingRingtone,
            'outgoing_ringtone_url' => $outgoingRingtone,
            'in_call_promo_coins' => $promoCoins,
            'in_call_promo_price_bdt' => $promoPrice,
            'in_call_promo_original_price_bdt' => $promoOrigPrice,
            'in_call_promo_teaser' => $merged['in_call_promo_teaser'] ?? 'I want to talk more with you. Recharge and call me back~',
            'in_call_promo_badge' => $merged['in_call_promo_badge'] ?? '50% OFF',
            'screenshot_protection_enabled' => (bool) filter_var($merged['screenshot_protection_enabled'] ?? '1', FILTER_VALIDATE_BOOLEAN),
            'screen_recording_protection_enabled' => (bool) filter_var($merged['screen_recording_protection_enabled'] ?? '1', FILTER_VALIDATE_BOOLEAN),
            'camera_filters_enabled' => (bool) filter_var($merged['camera_filters_enabled'] ?? '1', FILTER_VALIDATE_BOOLEAN),
            'call_minimize_enabled' => (bool) filter_var($merged['call_minimize_enabled'] ?? '1', FILTER_VALIDATE_BOOLEAN),
            'debug_mode_enabled' => (bool) filter_var($merged['debug_mode_enabled'] ?? '0', FILTER_VALIDATE_BOOLEAN),
            'debug_logs_enabled' => (bool) filter_var($merged['debug_logs_enabled'] ?? '0', FILTER_VALIDATE_BOOLEAN),
            'random_discovery_enabled' => (bool) filter_var($merged['random_discovery_enabled'] ?? '1', FILTER_VALIDATE_BOOLEAN),
            'video_call_enabled' => (bool) filter_var($merged['video_call_enabled'] ?? '1', FILTER_VALIDATE_BOOLEAN),
            'voice_call_enabled' => (bool) filter_var($merged['voice_call_enabled'] ?? '1', FILTER_VALIDATE_BOOLEAN),
            'max_incoming_call_ring_time' => max(10, min(120, (int) ($merged['max_incoming_call_ring_time'] ?? 45))),
            'available_users_per_page' => max(5, min(50, (int) ($merged['available_users_per_page'] ?? 20))),
            'random_sorting_enabled' => (bool) filter_var($merged['random_sorting_enabled'] ?? '1', FILTER_VALIDATE_BOOLEAN),
            'country_filter_enabled' => (bool) filter_var($merged['country_filter_enabled'] ?? '1', FILTER_VALIDATE_BOOLEAN),
            'gender_filter_enabled' => (bool) filter_var($merged['gender_filter_enabled'] ?? '1', FILTER_VALIDATE_BOOLEAN),
            'min_profile_require_avatar' => (bool) filter_var($merged['min_profile_require_avatar'] ?? '0', FILTER_VALIDATE_BOOLEAN),
            'min_profile_require_bio' => (bool) filter_var($merged['min_profile_require_bio'] ?? '0', FILTER_VALIDATE_BOOLEAN),
            'min_profile_require_age' => (bool) filter_var($merged['min_profile_require_age'] ?? '0', FILTER_VALIDATE_BOOLEAN),
            'filter_blocked_banned_users' => (bool) filter_var($merged['filter_blocked_banned_users'] ?? '1', FILTER_VALIDATE_BOOLEAN),
            'include_offline_users_in_random_discovery' => (bool) filter_var($merged['include_offline_users_in_random_discovery'] ?? '0', FILTER_VALIDATE_BOOLEAN),
            'in_call_recharge_offer' => [
                'preview_seconds'           => $freeSecs,
                'rate_per_minute'           => $videoRate,
                'rate_text'                 => "Continue Video Call 💎 {$videoRate}/min",
                'promo_coins'               => $promoCoins,
                'promo_price_bdt'           => $promoPrice,
                'formatted_promo_price_bdt' => 'BDT ' . number_format($promoPrice, 2),
                'promo_original_price_bdt'  => $promoOrigPrice,
                'formatted_original_price'  => 'BDT ' . number_format($promoOrigPrice, 2),
                'discount_badge'            => $merged['in_call_promo_badge'] ?? '50% OFF',
                'teaser_text'               => $merged['in_call_promo_teaser'] ?? 'Girls are still eagerly waiting for your reply. Recharge and enjoy happy time with her now~',
                'button_text'               => 'Get Coins',
            ],
        ];
    }

    /**
     * Get WebRTC ICE Servers (STUN & TURN for 4G/5G mobile data connectivity).
     */
    public static function getIceServers(): array
    {
        $iceServers = [
            [
                'urls' => [
                    'stun:stun.l.google.com:19302',
                    'stun:stun1.l.google.com:19302',
                    'stun:stun2.l.google.com:19302',
                    'stun:stun3.l.google.com:19302',
                    'stun:stun4.l.google.com:19302',
                    'stun:stun.cloudflare.com:3478',
                    'stun:global.stun.twilio.com:3478',
                    'stun:stun.services.mozilla.com',
                ],
            ],
            [
                'urls' => [
                    'turn:openrelay.metered.ca:80',
                    'turn:openrelay.metered.ca:443',
                    'turn:openrelay.metered.ca:443?transport=tcp',
                    'turn:openrelay.metered.ca:80?transport=tcp',
                    'turns:openrelay.metered.ca:443?transport=tcp',
                    'turns:openrelay.metered.ca:5349',
                ],
                'username'   => 'openrelay',
                'credential' => 'openrelay',
            ],
        ];

        $turnUrl = env('TURN_SERVER_URL') ?: env('TURN_URL') ?: env('COTURN_URL');
        $turnUser = env('TURN_SERVER_USERNAME') ?: env('TURN_USERNAME');
        $turnPass = env('TURN_SERVER_PASSWORD') ?: env('TURN_CREDENTIAL') ?: env('TURN_PASSWORD');
        $turnSecret = env('TURN_SERVER_SECRET') ?: env('TURN_SECRET') ?: env('COTURN_SECRET');

        if ($turnSecret && $turnUrl) {
            $ttl = 86400;
            $timestamp = time() + $ttl;
            $username = $timestamp . ':chinchins_user';
            $credential = base64_encode(hash_hmac('sha1', $username, $turnSecret, true));

            $coturnEntry = [
                'urls'       => is_array($turnUrl) ? $turnUrl : explode(',', $turnUrl),
                'username'   => $username,
                'credential' => $credential,
            ];
            array_unshift($iceServers, $coturnEntry);
        } elseif ($turnUrl) {
            $turnEntry = [
                'urls' => is_array($turnUrl) ? $turnUrl : explode(',', $turnUrl),
            ];
            if ($turnUser) $turnEntry['username'] = $turnUser;
            if ($turnPass) $turnEntry['credential'] = $turnPass;
            array_unshift($iceServers, $turnEntry);
        }

        return $iceServers;
    }
}
