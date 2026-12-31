<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\CoinPackage;
use App\Models\CoinTransaction;
use App\Models\User;
use App\Models\UserVipCardItem;
use App\Models\UserVipCardSubscription;
use App\Models\VipCard;
use App\Models\VipCardBanner;
use App\Models\VipPrivilegeCard;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class VipCardApiController extends Controller
{
    /**
     * Resolve authenticated user from Bearer Token (Sanctum), Session, or custom identifier.
     */
    protected function resolveUser(Request $request): ?User
    {
        // 1. Check Authorization Bearer token from header / input first
        $token = $request->bearerToken() 
              ?: $request->header('Authorization') 
              ?: $request->input('token') 
              ?: $request->input('auth_token');

        if ($token) {
            $tokenClean = trim(preg_replace('/^Bearer\s+/i', '', $token));
            if (class_exists('\Laravel\Sanctum\PersonalAccessToken')) {
                try {
                    $accessToken = \Laravel\Sanctum\PersonalAccessToken::findToken($tokenClean);
                    if ($accessToken && $accessToken->tokenable) {
                        return $accessToken->tokenable;
                    }
                } catch (\Throwable $e) {}
            }
        }

        // 2. Try Sanctum Bearer token guard & default user guard
        try {
            if (Auth::guard('sanctum')->check() && Auth::guard('sanctum')->user()) {
                return Auth::guard('sanctum')->user();
            }
            if ($request->user('sanctum')) {
                return $request->user('sanctum');
            }
            if ($request->user()) {
                return $request->user();
            }
        } catch (\Throwable $e) {}

        // 3. Check custom user identifier headers
        $headerUserId = $request->header('X-User-Id') 
                     ?? $request->header('User-Id') 
                     ?? $request->header('user-id') 
                     ?? $request->header('userId')
                     ?? $request->header('X-Account-Id')
                     ?? $request->header('Account-Id');

        if ($headerUserId) {
            $u = User::find($headerUserId) ?? User::where('account_id', $headerUserId)->first();
            if ($u) return $u;
        }

        // 4. Fallback: user_id, userId, id, account_id in request body / query
        $idParam = $request->input('user_id') ?? $request->input('userId') ?? $request->input('id') ?? $request->input('account_id');
        if ($idParam) {
            return User::find($idParam) ?? User::where('account_id', $idParam)->first();
        }

        return null;
    }

    public static function resolveMediaUrl(?string $raw): ?string
    {
        if (empty($raw)) return null;
        $clean = str_replace('\\', '/', trim($raw));
        $origin = app()->runningInConsole() ? rtrim((string) config('app.url'), '/') : rtrim(request()->getSchemeAndHttpHost(), '/');
        if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
            $path = ltrim((string) (parse_url($clean, PHP_URL_PATH) ?: ''), '/');
            if ($path !== '' && is_file(public_path($path))) {
                return $origin . '/' . $path;
            }
            return $clean;
        }
        return $origin . '/' . ltrim($clean, '/');
    }

    public static function detectMediaType(?string $url): string
    {
        if (empty($url)) return 'image';
        $clean = strtolower((string) parse_url($url, PHP_URL_PATH));
        return preg_match('/\.(mp4|webm|mov|m4v)$/', $clean) ? 'video' : 'image';
    }

    /**
     * Format Extra Perks array with absolute image/video URLs.
     */
    public static function formatExtraRewards(?array $rewards): array
    {
        if (empty($rewards)) return [];

        $formatted = [];
        foreach ($rewards as $reward) {
            if (!is_array($reward)) continue;
            $title = $reward['title'] ?? 'VIP Privilege';
            $tag = $reward['tag'] ?? 'Perk';
            $icon = $reward['icon'] ?? 'frame_avatar';
            $itemType = $reward['item_type'] ?? 'badge';
            $image = $reward['image'] ?? null;

            $imageUrl = null;
            if (!empty($image)) {
                $imageUrl = str_starts_with($image, 'http') ? $image : asset(ltrim($image, '/'));
            }

            $formatted[] = [
                'title'      => $title,
                'tag'        => $tag,
                'icon'       => $icon,
                'item_type'  => $itemType,
                'image'      => $image,
                'image_url'  => $imageUrl,
                'media_type' => static::detectMediaType($imageUrl),
            ];
        }

        return $formatted;
    }

    /**
     * Format Daily Schedule array (auto-fixes duplicate/missing day numbers + supports Video/Image Gift Boxes).
     */
    public static function formatDailySchedule(?array $schedule): array
    {
        if (empty($schedule)) return [];

        $formatted = [];
        $usedDays = [];
        foreach (array_values($schedule) as $idx => $item) {
            if (!is_array($item)) continue;
            $rawDay = (int) ($item['day'] ?? 0);
            $day = ($rawDay > 0 && !in_array($rawDay, $usedDays, true)) ? $rawDay : ($idx + 1);
            $usedDays[] = $day;
            $coins = (int) ($item['coins'] ?? 0);
            $extra = $item['extra'] ?? null;
            $giftTitle = $item['gift_title'] ?? $extra;
            $icon = $item['icon'] ?? null;
            $image = $item['image'] ?? null;

            $imageUrl = null;
            if (!empty($image)) {
                $imageUrl = str_starts_with($image, 'http') ? $image : asset(ltrim($image, '/'));
            }

            $formatted[] = [
                'day'        => $day,
                'day_label'  => static::getDayLabel($day),
                'coins'      => $coins,
                'extra'      => $extra,
                'gift_title' => $giftTitle,
                'icon'       => $icon,
                'image'      => $image,
                'image_url'  => $imageUrl,
                'media_type' => static::detectMediaType($imageUrl),
            ];
        }

        usort($formatted, fn($a, $b) => $a['day'] <=> $b['day']);
        return $formatted;
    }

    /**
     * Helper to get day suffix (1st, 2nd, 3rd, 4th...).
     */
    protected static function getDayLabel(int $day): string
    {
        if ($day % 100 >= 11 && $day % 100 <= 13) {
            return $day . 'th';
        }
        return match ($day % 10) {
            1 => $day . 'st',
            2 => $day . 'nd',
            3 => $day . 'rd',
            default => $day . 'th',
        };
    }

    /**
     * Format seconds into Days : Hours : Minutes : Seconds (DD : HH : MM : SS)
     */
    public static function formatCountdown(int $seconds): string
    {
        if ($seconds <= 0) {
            return '00 : 00 : 00 : 00';
        }

        $days = floor($seconds / 86400);
        $hours = floor(($seconds % 86400) / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        $secs = $seconds % 60;

        return sprintf('%02d : %02d : %02d : %02d', $days, $hours, $minutes, $secs);
    }

    /**
     * Get All Monthly & Weekly Privilege Card Packages with Schedule & Outfits.
     * GET /api/vip-cards (or GET /api/monthly-cards)
     */
    public function index(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);

        // Fetch cards from vip_privilege_cards table
        $cards = VipPrivilegeCard::where('is_active', true)
            ->orderBy('sort_order', 'asc')
            ->get();

        if ($cards->isEmpty()) {
            $cards = DB::table('vip_privilege_cards')->where('is_active', 1)->orderBy('sort_order', 'asc')->get();
        }

        $userSubscriptions = [];
        if ($user) {
            $userSubscriptions = UserVipCardSubscription::where('user_id', $user->id)
                ->where('status', 'active')
                ->where('expires_at', '>', Carbon::now())
                ->get()
                ->keyBy('vip_card_id');
        }

        $now = Carbon::now();

        $allSliders = VipCardBanner::where('status', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(function (VipCardBanner $b) {
                $url = static::resolveMediaUrl($b->media_url);
                return [
                    'id'          => $b->id,
                    'vip_card_id' => $b->vip_card_id,
                    'media_url'   => $url,
                    'media_type'  => $b->media_type ?: static::detectMediaType($url),
                    'sort_order'  => $b->sort_order,
                ];
            })
            ->values();

        $formattedCards = $cards->map(function ($card) use ($userSubscriptions, $now, $allSliders) {
            $sub = $userSubscriptions[$card->id] ?? null;

            $isSubscribed = $sub !== null;
            $remainingSeconds = $isSubscribed ? max(0, $now->diffInSeconds($sub->expires_at, false)) : 0;
            $currentDay = $isSubscribed ? $sub->getCurrentDayNumber() : 1;
            $hasClaimedToday = $isSubscribed ? $sub->hasClaimedToday() : false;

            $durationDays = (int) ($card->duration_days ?: 30);
            $offerDurationSeconds = $durationDays * 86400 - 60;
            $displayCountdownSeconds = $isSubscribed ? $remainingSeconds : $offerDurationSeconds;
            $countdownFormatted = static::formatCountdown($displayCountdownSeconds);

            $dailySchedule = is_string($card->daily_schedule) ? json_decode($card->daily_schedule, true) : ($card->daily_schedule ?? []);
            $extraRewards = is_string($card->extra_rewards) ? json_decode($card->extra_rewards, true) : ($card->extra_rewards ?? []);

            $formattedSchedule = static::formatDailySchedule($dailySchedule);
            $formattedRewards = static::formatExtraRewards($extraRewards);

            $instantCoins = (int) ($card->diamonds_reward ?? $card->instant_reward_coins ?? 32940);
            $dailyCoins = (int) ($card->daily_checkin_diamonds ?? $card->daily_checkin_total_coins ?? 26330);
            $costCoins = (int) ($card->cost_diamonds ?? $card->price_coins ?? (int) ($card->price ?? $card->price_bdt ?? 300));
            $totalCoins = (int) ($card->total_return_coins ?: ($instantCoins + $dailyCoins));

            $price = (float) ($card->price ?? $card->price_bdt ?? $costCoins);
            $name = $card->name ?? 'Super Monthly VIP Card';
            $perks = $card->perks ?? (!empty($formattedRewards) ? count($formattedRewards) . ' Perks' : '3 Perks');
            $outfits = $card->outfits ?? 'VIP Outfits';

            $instantText = $card->instant_reward_text ?: ('Gems in total ' . number_format($instantCoins));
            $dailyText = $card->daily_checkin_text ?: ('Gems in total ' . number_format($dailyCoins));

            $iconFullUrl = static::resolveMediaUrl($card->icon_url) ?: static::resolveMediaUrl('assets/images/vip/vip_card_badge.png');
            $animFullUrl = static::resolveMediaUrl($card->animation_url);
            $bgFullUrl = static::resolveMediaUrl($card->bg_image_url);
            $instantMediaUrl = static::resolveMediaUrl($card->instant_reward_media ?? null);
            $dailyMediaUrl = static::resolveMediaUrl($card->daily_checkin_media ?? null);
            $extraMediaUrl = static::resolveMediaUrl($card->extra_reward_media ?? null);

            return [
                'id'                            => $card->id,
                'name'                          => $name,
                'price'                         => $price,
                'diamonds_reward'               => $instantCoins,
                'cost_diamonds'                 => $costCoins,
                'daily_checkin_diamonds'        => $dailyCoins,
                'perks'                         => $perks,
                'outfits'                       => $outfits,
                'card_type'                     => $card->card_type ?? 'monthly_card',
                'category_name'                 => $card->category_name ?? $name,
                'badge_text'                    => $card->badge_text ?? 'VIP PRIVILEGE',
                'price_bdt'                     => (float) ($card->price_bdt ?? $price),
                'original_price_bdt'            => $card->original_price_bdt ? (float) $card->original_price_bdt : null,
                'formatted_price_bdt'           => $card->formatted_price_bdt ?? ('৳ ' . number_format($price, 0)),
                'formatted_original_price_bdt'  => $card->formatted_original_price_bdt ?? null,
                'discount_percent'              => $card->discount_percent ?? null,
                'price_coins'                   => $costCoins,
                'duration_days'                 => $durationDays,
                'instant_reward_coins'          => $instantCoins,
                'instant_reward_text'           => $instantText,
                'instant_reward_media_url'      => $instantMediaUrl,
                'daily_checkin_total_coins'     => $dailyCoins,
                'daily_checkin_text'            => $dailyText,
                'daily_checkin_media_url'       => $dailyMediaUrl,
                'extra_reward_media_url'        => $extraMediaUrl,
                'total_return_coins'            => $totalCoins,
                'card_color'                    => $card->card_color ?? '#FF4081',
                'banner_tag'                    => $card->banner_tag ?? 'Spend Less, Get More Gems!',
                'icon_url'                      => $card->icon_url,
                'icon_full_url'                 => $iconFullUrl,
                'animation_url'                 => $card->animation_url,
                'animation_full_url'            => $animFullUrl,
                'bg_image_url'                  => $card->bg_image_url,
                'bg_image_full_url'             => $bgFullUrl,
                'format'                        => $card->format ?? 'lottie',
                'description'                   => $card->description ?? 'VIP Privilege Card Subscription',
                'countdown_seconds'             => $displayCountdownSeconds,
                'countdown_timer'               => $countdownFormatted,
                'daily_schedule'                => $formattedSchedule,
                'extra_rewards'                 => $formattedRewards,
                'sliders'                       => $allSliders->filter(fn($s) => $s['vip_card_id'] === null || (int) $s['vip_card_id'] === (int) $card->id)->values()->all(),
                'user_subscription'             => [
                    'is_subscribed'     => $isSubscribed,
                    'subscription_id'   => $sub?->id,
                    'started_at'        => $sub?->started_at?->toIso8601String(),
                    'expires_at'        => $sub?->expires_at?->toIso8601String(),
                    'remaining_seconds' => $remainingSeconds,
                    'countdown_timer'   => $isSubscribed ? static::formatCountdown($remainingSeconds) : null,
                    'current_day'       => $currentDay,
                    'has_claimed_today' => $hasClaimedToday,
                    'claimed_days'      => $sub?->claimed_days ?? [],
                ],
            ];
        });

        $appConfig = \App\Models\AppSetting::getAppConfig();
        $sliders = $allSliders->all();

        $myItems = $user
            ? UserVipCardItem::with('sender:id,name,display_name,account_id')
                ->where('user_id', $user->id)
                ->where(fn($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->orderByDesc('is_equipped')
                ->orderByDesc('id')
                ->get()
                ->map(fn(UserVipCardItem $it) => static::formatInventoryItem($it))
                ->values()
                ->all()
            : [];

        // Support direct list format if requested
        if ($request->query('mode') === 'flat' || $request->query('format') === 'list') {
            return response()->json([
                'status' => true,
                'data'   => $formattedCards,
            ]);
        }

        $allSettings = \App\Models\AppSetting::getAllCached();
        $profileBannerBgUrl = static::resolveMediaUrl($allSettings['profile_spend_less_banner_bg'] ?? null);
        $profileBackgrounds = [
            'page_bg'              => static::resolveMediaUrl($allSettings['profile_page_bg'] ?? null),
            'my_gems_bg'           => static::resolveMediaUrl($allSettings['profile_my_gems_bg'] ?? null),
            'beans_center_bg'      => static::resolveMediaUrl($allSettings['profile_beans_center_bg'] ?? null),
            'spend_less_banner_bg' => $profileBannerBgUrl,
            'menu_grid_bg'         => static::resolveMediaUrl($allSettings['profile_menu_grid_bg'] ?? null),
            'settings_bg'          => static::resolveMediaUrl($allSettings['profile_settings_bg'] ?? null),
            'report_bg'            => static::resolveMediaUrl($allSettings['profile_report_bg'] ?? null),
            'gifts_received_bg'    => static::resolveMediaUrl($allSettings['profile_gifts_received_bg'] ?? null),
        ];

        $responsePayload = [
            'status'  => true,
            'message' => 'Premium VIP cards and privileges retrieved successfully.',
            'data'    => [
                'banner' => [
                    'title'        => 'Spend Less, Get More Gems!',
                    'subtitle'     => 'Update to New User Weekly Card',
                    'action_type'  => 'OPEN_PREMIUM_VIP',
                    'bg_image_url' => $profileBannerBgUrl,
                ],
                'profile_backgrounds' => $profileBackgrounds,
                'floating_banner'     => $appConfig['floating_vip_banner'] ?? null,
                'sliders'             => $sliders,
                'my_items'            => $myItems,
                'cards'               => $formattedCards,
            ],
            'sliders' => $sliders,
            'my_items'=> $myItems,
            'cards'   => $formattedCards,
        ];

        return response()->json($responsePayload, 200)->withHeaders([
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    /**
     * Get Floating Home Screen VIP Widget / Action Icon settings (supports Video & Image + Game Center / VIP Card destination).
     * GET /api/floating-banner, GET /api/floating-action-icon, GET /api/floating-widget, GET /api/vip-cards/banner
     */
    public function getFloatingBanner(Request $request = null): JsonResponse
    {
        $all = AppSetting::getAllCached();
        $isEnabled = (bool) filter_var($all['floating_vip_banner_enabled'] ?? '1', FILTER_VALIDATE_BOOLEAN);
        $title = $all['floating_vip_banner_title'] ?? 'Extra Gems';
        $subtitle = $all['floating_vip_banner_tag'] ?? 'Monthly Card';
        $targetAction = $all['floating_vip_banner_action'] ?? 'OPEN_PREMIUM_VIP';
        $imagePath = $all['floating_vip_banner_image'] ?? 'uploads/floating_action_icons/offervideo.webm';

        $mediaUrl = null;
        if (!empty($imagePath)) {
            $mediaUrl = (str_starts_with($imagePath, 'http://') || str_starts_with($imagePath, 'https://'))
                ? $imagePath
                : asset(ltrim($imagePath, '/'));
        } else {
            $mediaUrl = asset('uploads/floating_action_icons/offervideo.webm');
        }

        $ext = strtolower(pathinfo(parse_url($mediaUrl, PHP_URL_PATH) ?: $mediaUrl, PATHINFO_EXTENSION));
        $mediaType = in_array($ext, ['webm', 'mp4', 'mov', 'm4v', 'ogg'], true) ? 'video' : 'image';
        $targetScreen = $targetAction === 'OPEN_GAME_CENTER' ? '/games-center' : '/premium-vip';

        $payload = [
            'is_enabled'    => $isEnabled,
            'title'         => $title,
            'subtitle'      => $subtitle,
            'tag'           => $subtitle,
            'image_url'     => $mediaUrl,
            'media_url'     => $mediaUrl,
            'video_url'     => $mediaType === 'video' ? $mediaUrl : null,
            'media_type'    => $mediaType,
            'target_action' => $targetAction,
            'action_type'   => $targetAction,
            'target_screen' => $targetScreen,
        ];

        return response()->json([
            'success' => true,
            'status'  => true,
            'data'    => $payload,
        ], 200)->withHeaders([
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma'        => 'no-cache',
            'Expires'       => '0',
        ]);
    }

    /**
     * Get Logged-in User's Active Card Subscriptions & Claim Status.
     * GET /api/vip-cards/my-subscriptions (or GET /api/monthly-cards/my)
     */
    public function mySubscriptions(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json([
                'status'  => false,
                'message' => 'Unauthorized. Please login to view your VIP cards.',
            ], 401);
        }

        $subscriptions = UserVipCardSubscription::with('card')
            ->where('user_id', $user->id)
            ->orderBy('id', 'desc')
            ->get();

        $now = Carbon::now();
        $activeSubscriptions = [];

        foreach ($subscriptions as $sub) {
            if (!$sub->card) continue;

            $isActive = $sub->is_active;
            $remainingSeconds = $isActive ? max(0, $now->diffInSeconds($sub->expires_at, false)) : 0;
            $currentDay = $sub->getCurrentDayNumber();
            $hasClaimedToday = $sub->hasClaimedToday();

            $activeSubscriptions[] = [
                'subscription_id'   => $sub->id,
                'card_id'           => $sub->vip_card_id,
                'card_name'         => $sub->card->name,
                'card_type'         => $sub->card_type,
                'card_color'        => $sub->card->card_color ?? '#FF4081',
                'is_active'         => $isActive,
                'started_at'        => $sub->started_at?->toIso8601String(),
                'expires_at'        => $sub->expires_at?->toIso8601String(),
                'remaining_seconds' => $remainingSeconds,
                'countdown_timer'   => static::formatCountdown($remainingSeconds),
                'current_day'       => $currentDay,
                'total_days'        => $sub->card->duration_days,
                'has_claimed_today' => $hasClaimedToday,
                'claimed_days'      => $sub->claimed_days ?? [],
                'daily_schedule'    => static::formatDailySchedule($sub->card->daily_schedule ?? []),
                'extra_rewards'     => static::formatExtraRewards($sub->card->extra_rewards ?? []),
            ];
        }

        return response()->json([
            'status'  => true,
            'message' => 'User card subscriptions retrieved successfully.',
            'data'    => [
                'user_coins'     => (int) $user->coins,
                'subscriptions'  => $activeSubscriptions,
            ],
        ], 200);
    }

    /**
     * Purchase a VIP / Monthly Card using In-App Balance or Deposit.
     * POST /api/vip-cards/purchase
     */
    public function purchase(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json([
                'status'  => false,
                'message' => 'Unauthorized. Please login to purchase a VIP card.',
            ], 401);
        }

        $cardId = $request->input('card_id') ?? $request->input('id');
        $cardType = $request->input('card_type');

        $card = null;
        if ($cardId) {
            $card = VipPrivilegeCard::find($cardId) ?? DB::table('vip_privilege_cards')->where('id', $cardId)->first();
        } elseif ($cardType) {
            $card = VipPrivilegeCard::where('card_type', $cardType)->first() ?? DB::table('vip_privilege_cards')->where('card_type', $cardType)->first();
        }

        if (!$card) {
            return response()->json([
                'status'  => false,
                'message' => 'Selected VIP Card package is not available.',
            ], 404);
        }

        // Check user balance
        $priceCoins = (int) ($card->cost_diamonds ?? $card->price_coins ?? $card->price ?? $card->price_bdt ?? 300);
        if ((int) $user->coins < $priceCoins) {
            return response()->json([
                'status'              => false,
                'message'             => "Insufficient Gems/Coins balance! Required: {$priceCoins} coins, You have: {$user->coins} coins.",
                'required_coins'      => $priceCoins,
                'current_coins'       => (int) $user->coins,
                'redirect_to_deposit' => true,
            ], 200);
        }

        return DB::transaction(function () use ($user, $card, $priceCoins, $request) {
            // Deduct price from coins
            $user->decrement('coins', $priceCoins);

            // Credit Instant Reward Coins immediately!
            $instantReward = (int) ($card->diamonds_reward ?? $card->instant_reward_coins ?? $card->total_return_coins ?? 0);
            if ($instantReward > 0) {
                $user->increment('coins', $instantReward);
            }

            // Record transaction
            CoinTransaction::create([
                'user_id'          => $user->id,
                'amount'           => -$priceCoins,
                'type'             => 'card_purchase',
                'description'      => "Purchased {$card->name} (Price: {$priceCoins} Gems, Instant Reward: +{$instantReward} Gems)",
                'balance_after'    => $user->fresh()->coins,
            ]);

            $durationDays = (int) ($card->duration_days ?: 30);
            $now = Carbon::now();
            $expiresAt = $now->copy()->addDays($durationDays);

            // Create subscription
            $subscription = UserVipCardSubscription::create([
                'user_id'         => $user->id,
                'vip_card_id'     => $card->id,
                'card_type'       => $card->card_type ?? 'monthly_card',
                'price_paid'      => $card->price_bdt ?? $priceCoins,
                'payment_method'  => $request->input('payment_method', 'coins'),
                'started_at'      => $now,
                'expires_at'      => $expiresAt,
                'claimed_days'    => [1], // Day 1 instant reward claimed upon purchase
                'last_claimed_at' => $now,
                'status'          => 'active',
            ]);

            // Grant Card Badge/Video + Extra Outfits/VIP Privileges into buyer's stock (can Equip or Gift!)
            $grantedItems = [];
            $primaryMedia = $card->animation_url ?: $card->icon_url;
            if (!empty($primaryMedia)) {
                $grantedItems[] = UserVipCardItem::create([
                    'user_id'     => $user->id,
                    'vip_card_id' => $card->id,
                    'item_type'   => 'badge',
                    'title'       => $card->name . ' Badge',
                    'tag'         => $card->badge_text ?: ($durationDays . 'd'),
                    'media_url'   => $primaryMedia,
                    'media_type'  => static::detectMediaType($primaryMedia),
                    'is_equipped' => false,
                    'expires_at'  => $expiresAt,
                ]);
            }

            $extraRewards = is_string($card->extra_rewards) ? json_decode($card->extra_rewards, true) : ($card->extra_rewards ?? []);
            if (is_array($extraRewards)) {
                foreach ($extraRewards as $perk) {
                    if (!is_array($perk)) continue;
                    $pImg = $perk['image'] ?? null;
                    $grantedItems[] = UserVipCardItem::create([
                        'user_id'     => $user->id,
                        'vip_card_id' => $card->id,
                        'item_type'   => $perk['item_type'] ?? 'badge',
                        'title'       => $perk['title'] ?? 'VIP Privilege',
                        'tag'         => $perk['tag'] ?? ($durationDays . 'd'),
                        'media_url'   => $pImg,
                        'media_type'  => static::detectMediaType($pImg),
                        'is_equipped' => false,
                        'expires_at'  => $expiresAt,
                    ]);
                }
            }

            return response()->json([
                'status'  => true,
                'message' => "Congratulations! {$card->name} activated successfully! Instant {$instantReward} Gems & VIP items added to your stock.",
                'data'    => [
                    'subscription_id'      => $subscription->id,
                    'card_name'            => $card->name,
                    'instant_reward_coins' => $instantReward,
                    'new_coins_balance'    => (int) $user->fresh()->coins,
                    'expires_at'           => $expiresAt->toIso8601String(),
                    'duration_days'        => $durationDays,
                    'granted_items_count'  => count($grantedItems),
                ],
            ], 200);
        });
    }

    /**
     * Claim Daily Scheduled Reward Coins / Gems.
     * POST /api/vip-cards/claim-daily
     */
    public function claimDaily(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json([
                'status'  => false,
                'message' => 'Unauthorized. Please login to claim daily reward.',
            ], 401);
        }

        $subscriptionId = $request->input('subscription_id');
        $cardId = $request->input('card_id') ?? $request->input('id');

        $subscription = UserVipCardSubscription::with('card')
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->where('expires_at', '>', Carbon::now())
            ->when($subscriptionId, fn($q) => $q->where('id', $subscriptionId))
            ->when($cardId, fn($q) => $q->where('vip_card_id', $cardId))
            ->first();

        if (!$subscription || !$subscription->card) {
            return response()->json([
                'status'  => false,
                'message' => 'No active VIP Card subscription found.',
            ], 404);
        }

        $currentDay = $subscription->getCurrentDayNumber();
        $claimedDays = $subscription->claimed_days ?? [];

        if (in_array($currentDay, $claimedDays)) {
            return response()->json([
                'status'       => false,
                'message'      => "You have already claimed Day {$currentDay} reward today! Come back tomorrow for next day bonus.",
                'current_day'  => $currentDay,
                'claimed_days' => $claimedDays,
            ], 200);
        }

        // Find coins & gift box for today from daily_schedule
        $dailySchedule = is_string($subscription->card->daily_schedule) ? json_decode($subscription->card->daily_schedule, true) : ($subscription->card->daily_schedule ?? []);
        $todayCoins = 500;
        $extraReward = null;
        $dayGiftMedia = null;

        foreach (array_values($dailySchedule) as $idx => $item) {
            $d = (int) ($item['day'] ?? ($idx + 1));
            if ($d === $currentDay) {
                $todayCoins = (int) ($item['coins'] ?? 500);
                $extraReward = $item['gift_title'] ?? ($item['extra'] ?? null);
                $dayGiftMedia = $item['image'] ?? null;
                break;
            }
        }

        return DB::transaction(function () use ($user, $subscription, $currentDay, $claimedDays, $todayCoins, $extraReward, $dayGiftMedia) {
            // Credit today's reward
            if ($todayCoins > 0) {
                $user->increment('coins', $todayCoins);
            }

            // Grant Day Gift Box (Video/Image) into user's stock if present
            if (!empty($dayGiftMedia) || !empty($extraReward)) {
                UserVipCardItem::create([
                    'user_id'     => $user->id,
                    'vip_card_id' => $subscription->vip_card_id,
                    'item_type'   => 'gift_box',
                    'title'       => $extraReward ?: ("Day {$currentDay} Gift Box"),
                    'tag'         => "Day {$currentDay}",
                    'media_url'   => $dayGiftMedia,
                    'media_type'  => static::detectMediaType($dayGiftMedia),
                    'is_equipped' => false,
                    'expires_at'  => $subscription->expires_at,
                ]);
            }

            // Append today to claimed_days
            $claimedDays[] = $currentDay;
            $subscription->claimed_days = array_values(array_unique($claimedDays));
            $subscription->last_claimed_at = Carbon::now();
            $subscription->save();

            // Record transaction
            CoinTransaction::create([
                'user_id'          => $user->id,
                'amount'           => $todayCoins,
                'type'             => 'card_daily_claim',
                'description'      => "Claimed {$subscription->card->name} Day {$currentDay} Bonus (+{$todayCoins} Gems)",
                'balance_after'    => $user->fresh()->coins,
            ]);

            return response()->json([
                'status'  => true,
                'message' => "Day {$currentDay} bonus claimed successfully! +{$todayCoins} Gems added to your wallet.",
                'data'    => [
                    'day'               => $currentDay,
                    'claimed_coins'     => $todayCoins,
                    'extra_reward'      => $extraReward,
                    'new_coins_balance' => (int) $user->fresh()->coins,
                    'claimed_days'      => $subscription->claimed_days,
                ],
            ], 200);
        });
    }

    /**
     * Admin: Create or Store New VIP Card Package.
     * POST /api/admin/vip-cards
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'card_type'                 => 'required|string',
            'name'                      => 'required|string',
            'price_bdt'                 => 'required|numeric',
            'price_coins'               => 'required|integer',
            'duration_days'             => 'required|integer',
            'instant_reward_coins'      => 'required|integer',
            'daily_checkin_total_coins' => 'required|integer',
            'total_return_coins'        => 'required|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $card = VipPrivilegeCard::create($request->all());

        return response()->json([
            'status'  => true,
            'message' => 'VIP Card created successfully.',
            'data'    => $card,
        ], 201);
    }

    /**
     * Admin: Update VIP Card Package.
     * POST /api/admin/vip-cards/{id}
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $card = VipPrivilegeCard::find($id);
        if (!$card) {
            return response()->json(['status' => false, 'message' => 'VIP Card not found.'], 404);
        }

        $card->update($request->all());

        return response()->json([
            'status'  => true,
            'message' => 'VIP Card updated successfully.',
            'data'    => $card,
        ], 200);
    }

    /**
     * Admin: Delete VIP Card.
     * DELETE /api/admin/vip-cards/{id}
     */
    public function destroy(int $id): JsonResponse
    {
        $card = VipPrivilegeCard::find($id);
        if (!$card) {
            return response()->json(['status' => false, 'message' => 'VIP Card not found.'], 404);
        }

        $card->delete();

        return response()->json([
            'status'  => true,
            'message' => 'VIP Card deleted successfully.',
        ], 200);
    }

    public static function formatInventoryItem(UserVipCardItem $it): array
    {
        $url = !empty($it->media_url)
            ? (str_starts_with($it->media_url, 'http') ? $it->media_url : asset(ltrim($it->media_url, '/')))
            : null;
        return [
            'id'           => $it->id,
            'vip_card_id'  => $it->vip_card_id,
            'item_type'    => $it->item_type,
            'title'        => $it->title,
            'tag'          => $it->tag,
            'media_url'    => $url,
            'media_type'   => $it->media_type ?: static::detectMediaType($url),
            'is_equipped'  => (bool) $it->is_equipped,
            'from_user_id' => $it->from_user_id,
            'from_name'    => $it->sender?->display_name ?? $it->sender?->name,
            'expires_at'   => $it->expires_at?->toIso8601String(),
        ];
    }

    /**
     * GET /api/vip-cards/my-items — User's owned & gifted VIP Badges, Frames, Videos & Gift Boxes
     */
    public function myItems(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthorized.'], 401);
        }

        $items = UserVipCardItem::with('sender:id,name,display_name,account_id')
            ->where('user_id', $user->id)
            ->where(fn($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->orderByDesc('is_equipped')
            ->orderByDesc('id')
            ->get()
            ->map(fn(UserVipCardItem $it) => static::formatInventoryItem($it))
            ->values();

        return response()->json([
            'status' => true,
            'items'  => $items,
        ]);
    }

    /**
     * POST /api/vip-cards/items/{id}/equip — Equip a VIP Badge / Frame / Video on User Profile
     */
    public function equipItem(Request $request, int $id): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthorized.'], 401);
        }

        $item = UserVipCardItem::where('id', $id)->where('user_id', $user->id)->first();
        if (!$item) {
            return response()->json(['status' => false, 'message' => 'Item not found in your stock.'], 404);
        }

        DB::transaction(function () use ($user, $item) {
            $newState = !$item->is_equipped;
            if ($newState) {
                UserVipCardItem::where('user_id', $user->id)
                    ->where('item_type', $item->item_type)
                    ->where('id', '!=', $item->id)
                    ->update(['is_equipped' => false]);
            }
            $item->is_equipped = $newState;
            $item->save();

            // Sync equipped avatar frame / badge onto user profile if column exists
            if (in_array($item->item_type, ['avatar_frame', 'badge', 'outfit'], true) && !empty($item->media_url)) {
                if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'avatar_frame')) {
                    $user->avatar_frame = $newState ? $item->media_url : null;
                    $user->save();
                }
            }
        });

        return response()->json([
            'status'  => true,
            'message' => $item->is_equipped ? "Equipped '{$item->title}' on your profile!" : "Unequipped '{$item->title}'.",
            'item'    => static::formatInventoryItem($item->fresh()),
        ]);
    }

    /**
     * POST /api/vip-cards/items/{id}/gift — Gift an owned VIP Badge / Video / Gift Box to another user
     */
    public function giftItem(Request $request, int $id): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthorized.'], 401);
        }

        $recipientKey = trim((string) ($request->input('recipient_account_id') ?? $request->input('recipient_user_id') ?? ''));
        if ($recipientKey === '') {
            return response()->json(['status' => false, 'message' => 'Please enter recipient User ID / Account ID.'], 422);
        }

        $recipient = User::where('account_id', $recipientKey)->orWhere('id', $recipientKey)->first();
        if (!$recipient) {
            return response()->json(['status' => false, 'message' => "User '{$recipientKey}' not found."], 404);
        }
        if ($recipient->id === $user->id) {
            return response()->json(['status' => false, 'message' => 'You cannot gift an item to yourself.'], 422);
        }

        $item = UserVipCardItem::where('id', $id)->where('user_id', $user->id)->first();
        if (!$item) {
            return response()->json(['status' => false, 'message' => 'Item not found in your stock.'], 404);
        }

        $item->update([
            'user_id'      => $recipient->id,
            'from_user_id' => $user->id,
            'is_equipped'  => false,
        ]);

        return response()->json([
            'status'  => true,
            'message' => "Gifted '{$item->title}' to " . ($recipient->display_name ?? $recipient->name) . "! They can now use it on their profile.",
        ]);
    }
}
