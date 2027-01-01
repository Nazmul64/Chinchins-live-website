<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Gift;
use App\Models\User;
use App\Models\UserGift;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ProfileController extends Controller
{
    /**
     * Get home feed / list of real users from database for Home Page.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $query = User::with(['kycVerification', 'wallet'])
            ->where('is_active', true)
            ->where('is_locked', false);

        // Normalize country filter (Supports all countries worldwide: BD, PK, IN, NP, PH, BT, MY, SA, AE, AF, US, etc.)
        $countryParam = $request->input('country') ?? $request->input('country_code') ?? $request->input('region');
        if (!empty($countryParam)) {
            $country = trim($countryParam);
            $countryUpper = strtoupper($country);
            if (!in_array($countryUpper, ['ALL', 'GLOBAL', 'WORLD', 'ANY', ''])) {
                $iso = \App\Services\CountryService::toIso($country);
                $found = \App\Services\CountryService::find($country);
                $variants = array_unique(array_filter([
                    $country,
                    $countryUpper,
                    $iso,
                    $found['name'] ?? null,
                    $found['iso3'] ?? null,
                ]));

                // Strictly filter by the requested country (if 0 users in that country, return empty instead of mixing other countries)
                $query->where(function ($sub) use ($variants) {
                    foreach ($variants as $v) {
                        $sub->orWhere('country', 'LIKE', "%{$v}%");
                    }
                });
            }
        }

        if ($request->filled('gender') && $request->gender !== 'all' && $request->gender !== 'any') {
            $query->where('gender', $request->gender);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('name', 'LIKE', "%{$s}%")
                  ->orWhere('nickname', 'LIKE', "%{$s}%")
                  ->orWhere('account_id', 'LIKE', "%{$s}%")
                  ->orWhere('country', 'LIKE', "%{$s}%")
                  ->orWhere('city', 'LIKE', "%{$s}%");
            });
        }

        // Check Admin Setting for Offline User Visibility (Default 1 so all active registered users are shown)
        $showOfflineSetting = \App\Models\AppSetting::get('show_offline_users', '1');
        $canShowOffline = filter_var($showOfflineSetting, FILTER_VALIDATE_BOOLEAN) || $showOfflineSetting === '1' || $showOfflineSetting === 'true';

        if (!$canShowOffline && !$request->has('include_offline') && !$request->has('search')) {
            $query->where(function ($q) {
                $q->where('is_online', true)
                  ->orWhere('online_status', 'online')
                  ->orWhere('last_seen_at', '>=', now()->subHours(24));
            });
        }

        // Order: Currently Live broadcasters at the very top (newest live first), then Online users, then newest registered
        $query->orderByRaw("(SELECT MAX(COALESCE(ls.started_at, ls.created_at)) FROM live_streams ls WHERE ls.host_id = users.id AND ls.status IN ('live', 'active')) DESC")
              ->orderByDesc('is_online')
              ->orderByDesc('last_seen_at')
              ->orderByDesc('id');

        $perPage = (int) $request->input('per_page', 30);
        $users = $query->paginate($perPage);

        // Fetch active live streams map for these users
        $userIds = collect($users->items())->pluck('id')->toArray();
        $activeLiveStreams = \App\Models\LiveStream::whereIn('host_id', $userIds)
            ->whereIn('status', ['live', 'active'])
            ->get()
            ->keyBy('host_id');

        $formattedUsers = collect($users->items())->map(function ($u) use ($activeLiveStreams) {
            $videoRate = (int) ($u->video_call_rate ?: 100);
            $liveStream = $activeLiveStreams->get($u->id);
            $isLive = !empty($liveStream);
            $onlineStatus = $isLive ? 'in_live' : ($u->current_status ?? $u->online_status ?? ($u->is_online ? 'online' : 'offline'));

            return [
                'id'              => $u->id,
                'account_id'      => $u->account_id ?: (string) $u->id,
                'name'            => $u->display_name,
                'display_name'    => $u->display_name,
                'nickname'        => $u->nickname ?: $u->display_name,
                'avatar'          => $u->avatar_url,
                'avatar_url'      => $u->avatar_url,
                'profile_picture' => $u->avatar_url,
                'cover_photo_url' => $u->cover_photo_url,
                'gallery_images'  => $u->gallery_image_urls,
                'photos'          => $u->gallery_image_urls,
                'gender'          => $u->gender ?: 'female',
                'age'             => $u->display_age,
                'display_age'     => $u->display_age,
                'level'           => $u->display_level,
                'level_number'    => (int) preg_replace('/[^0-9]/', '', (string) $u->display_level) ?: 1,
                'display_level'   => $u->display_level,
                'country'         => $u->country ?: 'Bangladesh',
                'country_code'    => $u->country_code ?: 'BD',
                'country_flag'    => $u->country_flag ?: '🇧🇩',
                'city'            => $u->city ?: 'Dhaka',
                'is_active'       => (bool) $u->is_active,
                'is_online'       => (bool) $u->is_online,
                'is_available'    => (bool) ($u->is_available && !$isLive),
                'is_live'         => $isLive,
                'is_pulsing'      => $isLive, // For animated pulsating camera button in Flutter
                'live_stream_id'  => $liveStream?->id,
                'live_stream'     => $liveStream ? [
                    'id'              => $liveStream->id,
                    'room_id'         => (string) $liveStream->id,
                    'channel_name'    => $liveStream->channel_name,
                    'title'           => $liveStream->title,
                    'cover_image_url' => $liveStream->cover_image_url,
                    'viewer_count'    => (int) $liveStream->viewer_count,
                    'likes_count'     => (int) ($liveStream->likes_count ?? 0),
                    'livekit_url'     => config('services.livekit.url', env('LIVEKIT_URL', 'wss://chinchins.live/livekit')),
                ] : null,
                'online_status'   => $onlineStatus,
                'current_status'  => $onlineStatus,
                'status_text'     => $isLive ? '🔴 In Live Streaming' : $u->status_text,
                
                // 🏷️ Top-Left Live / Online Badge Specs
                'live_badge'      => [
                    'label'                => $isLive ? 'Live' : ($u->is_online ? 'Online' : 'Offline'),
                    'type'                 => $isLive ? 'live' : ($u->is_online ? 'online' : 'offline'),
                    'is_live'              => $isLive,
                    'is_online'            => (bool) $u->is_online,
                    'sound_wave_animation' => $isLive, // 3 equalizer bars jump when Live
                    'equalizer_bars_count' => 3,
                    'badge_style'          => $isLive ? 'purple_gradient' : ($u->is_online ? 'glass_dark' : 'glass_subtle'),
                    'gradient_colors'      => $isLive ? ['#A855F7', '#EC4899'] : ['rgba(0,0,0,0.45)', 'rgba(0,0,0,0.45)'],
                    'dot_color'            => $isLive ? '#FFFFFF' : ($u->is_online ? '#22C55E' : '#9CA3AF'),
                    'has_dot'              => !$isLive,
                ],

                // 🛡️ Top Verified Badge Specs
                'verified_badge'  => [
                    'is_verified'          => (bool) $u->is_verified,
                    'badge_type'           => 'verified_v',
                    'label'                => 'V',
                    'color'                => '#38BDF8',
                    'icon_url'             => url('assets/images/badges/verified_v.png'),
                ],

                // 🎥 Bottom-Right Floating Video Action Button Specs
                'action_button'   => [
                    'type'                 => $isLive ? 'join_live' : 'video_call',
                    'icon'                 => 'video_camera',
                    'is_live'              => $isLive,
                    'is_animating'         => $isLive, // Pulsing wave ripple animation
                    'animation_type'       => $isLive ? 'pulsing_ripple' : 'none',
                    'gradient_colors'      => ['#8B5CF6', '#EC4899'],
                    'shape'                => 'notched_floating_circle',
                    'notch_position'       => 'bottom_right',
                    'notch_radius'         => 28,
                ],

                // 📐 Card Notched Layout Specs
                'card_design'     => [
                    'has_bottom_right_notch' => true,
                    'notch_radius'           => 28,
                    'corner_radius'          => 16,
                    'button_floating_outside'=> true,
                ],

                'last_active_at'  => $u->last_seen_at ? $u->last_seen_at->toIso8601String() : null,
                'is_busy'         => (bool) ($u->is_busy || $isLive),
                'is_free_caller'  => (bool) $u->is_free_caller,
                'is_verified'     => (bool) $u->is_verified,
                'video_call_rate' => $videoRate,
                'rate_per_minute' => $videoRate,
                'coins'              => (int) $u->coins,
                'coins_balance'      => (int) $u->coins,
                'introduction'       => $u->introduction ?: 'Welcome to my live room! Feel free to video call me.',
                'interest_tags'      => $u->interest_tags,
                'speaking_languages' => $u->speaking_languages,
                'tags'               => $u->interest_tags,
                'languages'          => $u->speaking_languages,
                'charm_level'        => $u->charm_level ?: 'Lv4',
            ];
        });

        return response()->json([
            'status'     => true,
            'success'    => true,
            'message'    => 'Streamers loaded successfully from database',
            'data'       => [
                'users'        => $formattedUsers,
                'streamers'    => $formattedUsers,
                'hosts'        => $formattedUsers,
                'total'        => $users->total(),
                'current_page' => $users->currentPage(),
                'last_page'    => $users->lastPage(),
                'per_page'     => $users->perPage(),
            ],
            'users'      => $formattedUsers,
            'streamers'  => $formattedUsers,
            'hosts'      => $formattedUsers,
        ], 200);
    }

    /**
     * Get worldwide countries list with name, ISO codes, emoji flag, and dial code.
     * GET /api/countries or GET /api/app/countries
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getCountries(Request $request): JsonResponse
    {
        if (\Illuminate\Support\Facades\Schema::hasTable('countries')) {
            $dbRows = \App\Models\Country::where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['name', 'code', 'iso3', 'flag', 'dial_code']);

            $countries = $dbRows->map(fn ($c) => [
                'name'      => $c->name,
                'code'      => $c->code,
                'iso3'      => $c->iso3 ?? '',
                'flag'      => $c->flag ?: '🌐',
                'dial_code' => $c->dial_code ?: '+',
            ])->values()->all();
        } else {
            $countries = User::getAllCountries();
        }

        if ($request->filled('q') || $request->filled('search')) {
            $q = strtolower(trim($request->input('q', $request->input('search'))));
            $countries = array_values(array_filter($countries, function ($item) use ($q) {
                return str_contains(strtolower($item['name']), $q)
                    || str_contains(strtolower($item['code']), $q)
                    || str_contains(strtolower($item['iso3'] ?? ''), $q)
                    || str_contains(strtolower($item['dial_code'] ?? ''), $q);
            }));
        }

        return response()->json([
            'status'  => true,
            'message' => count($countries) . ' active countries loaded successfully.',
            'data'    => [
                'default'   => $countries[0]['name'] ?? 'Bangladesh',
                'countries' => $countries,
            ],
            'countries' => $countries,
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    /**
     * Search users by 8-digit Account ID, UID, Name, or Nickname.
     * GET /api/search?q=84920183 or GET /api/users/search?search=84920183
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function search(Request $request): JsonResponse
    {
        $term = trim($request->input('q') ?? $request->input('search') ?? $request->input('account_id') ?? $request->input('id') ?? '');

        if (empty($term)) {
            return response()->json([
                'status'  => false,
                'message' => 'Please provide a search term (account_id, name, or nickname).',
                'data'    => [],
            ], 422);
        }

        $query = User::with(['kycVerification', 'wallet']);

        // Exact match prioritized for Account ID or internal ID
        if (is_numeric($term)) {
            $exactUser = User::with(['kycVerification', 'wallet'])
                ->where('account_id', $term)
                ->orWhere('id', (int) $term)
                ->first();

            if ($exactUser) {
                return response()->json([
                    'status'      => true,
                    'message'     => "User found with ID {$term}",
                    'data'        => [
                        'exact_match' => true,
                        'user'        => $exactUser,
                        'users'       => [$exactUser],
                        'total'       => 1,
                    ],
                    'user'        => $exactUser,
                    'users'       => [$exactUser],
                    'exact_match' => true,
                ], 200);
            }
        }

        // Fuzzy search by Name, Nickname, Account ID, Phone
        $users = $query->where(function ($q) use ($term) {
            $q->where('account_id', 'LIKE', "%{$term}%")
              ->orWhere('name', 'LIKE', "%{$term}%")
              ->orWhere('nickname', 'LIKE', "%{$term}%")
              ->orWhere('phone', 'LIKE', "%{$term}%");
        })->latest()->take(30)->get();

        $firstUser = $users->first();

        return response()->json([
            'status'      => true,
            'message'     => count($users) . ' users found for search query.',
            'data'        => [
                'exact_match' => false,
                'user'        => $firstUser,
                'users'       => $users,
                'total'       => count($users),
            ],
            'user'        => $firstUser,
            'users'       => $users,
            'exact_match' => false,
        ], 200);
    }

    /**
     * Resolve the target user from Sanctum token, request user, headers, or user_id/account_id fallback.
     *
     * @param Request $request
     * @return User|null
     */
    protected function resolveUser(Request $request): ?User
    {
        // 1. Check Authorization Bearer token from header / input first
        $token = $request->bearerToken() 
              ?: $request->header('Authorization') 
              ?: $request->input('token') 
              ?: $request->input('auth_token');

        if ($token) {
            $tokenClean = trim(str_replace(['Bearer', 'bearer'], '', $token));
            $accessToken = \Laravel\Sanctum\PersonalAccessToken::findToken($tokenClean);
            if ($accessToken && $accessToken->tokenable) {
                return $accessToken->tokenable;
            }
        }

        // 2. Try Sanctum Bearer token guard
        if ($request->user('sanctum')) {
            return $request->user('sanctum');
        }

        // 3. Try default request user
        if ($request->user()) {
            return $request->user();
        }

        // 4. Check custom user identifier headers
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

        // 5. Fallback: user_id, userId, account_id, accountId, id, phone, email in request body / query
        $idParam = $request->input('user_id') ?? $request->input('userId') ?? $request->input('id');
        if ($idParam) {
            $u = User::find($idParam);
            if ($u) return $u;
        }

        $accParam = $request->input('account_id') ?? $request->input('accountId');
        if ($accParam) {
            $u = User::where('account_id', $accParam)->first();
            if ($u) return $u;
        }

        if ($request->filled('phone')) {
            return User::where('phone', $request->phone)->first();
        }

        if ($request->filled('email')) {
            return User::where('email', $request->email)->first();
        }

        return null;
    }

    /**
     * Get profile by ID or Account ID, or current user.
     *
     * @param Request $request
     * @param string|null $id
     * @return JsonResponse
     */
    public function show(Request $request, ?string $id = null): JsonResponse
    {
        $targetId = ($id !== null && $id !== 'me') ? $id : ($request->input('user_id') ?? $request->input('id'));
        if ($targetId) {
            $user = User::where('id', $targetId)
                ->orWhere('account_id', $targetId)
                ->first();
        } else {
            $user = $this->resolveUser($request);
        }

        if (!$user) {
            return response()->json([
                'status'  => false,
                'message' => 'User profile not found. Please provide user_id or Authorization Bearer token.',
            ], 404);
        }

        // Fetch received gifts grouped by gift from UserGift and GiftTransaction
        $giftSummaries = UserGift::where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                  ->orWhere('receiver_id', $user->id);
            })
            ->with('gift')
            ->select('gift_id', DB::raw('SUM(COALESCE(quantity, 1)) as total_quantity'), DB::raw('SUM(COALESCE(total_coins, coin_amount, 0)) as total_coins_sum'), DB::raw('MAX(COALESCE(coins_per_unit, coin_amount, 0)) as unit_coins'))
            ->groupBy('gift_id')
            ->orderBy('total_coins_sum', 'desc')
            ->get();

        if ($giftSummaries->isEmpty()) {
            $giftTxSummaries = \App\Models\GiftTransaction::where('receiver_id', $user->id)
                ->with('gift')
                ->select('gift_id', DB::raw('SUM(COALESCE(quantity, 1)) as total_quantity'), DB::raw('SUM(COALESCE(coins_spent, total_coins, 0)) as total_coins_sum'))
                ->groupBy('gift_id')
                ->orderBy('total_coins_sum', 'desc')
                ->get();
            $giftSummaries = $giftTxSummaries;
        }

        $formattedGifts = [];
        $totalItemsCount = 0;
        $totalCoinsReceived = 0;

        foreach ($giftSummaries as $item) {
            $gift = $item->gift;
            if (!$gift) continue;

            $qty = (int) $item->total_quantity;
            $coinsPerUnit = (int) ($item->unit_coins ?: $gift->coins);
            $totalCoins = (int) ($item->total_coins_sum ?: ($coinsPerUnit * $qty));

            $totalItemsCount += $qty;
            $totalCoinsReceived += $totalCoins;

            $formattedGifts[] = [
                'gift_id'         => $gift->id,
                'name'            => $gift->name,
                'image_url'       => $gift->image_url,
                'coins'           => $coinsPerUnit,
                'formatted_coins' => Gift::formatCoins($coinsPerUnit),
                'quantity'        => $qty,
                'count_label'     => 'x' . $qty,
                'total_coins'     => $totalCoins,
                'formatted_total' => Gift::formatCoins($totalCoins),
            ];
        }

        // Top Fan (from gifts coins or fallback to top liker)
        $topFanRecord = UserGift::where('user_id', $user->id)
            ->whereNotNull('sender_id')
            ->where('sender_id', '!=', $user->id)
            ->select('sender_id', DB::raw('SUM(total_coins) as fan_coins'))
            ->groupBy('sender_id')
            ->orderBy('fan_coins', 'desc')
            ->with('sender')
            ->first();

        $topFan = null;
        if ($topFanRecord && $topFanRecord->sender) {
            $topFan = [
                'id'           => $topFanRecord->sender->id,
                'name'         => $topFanRecord->sender->display_name,
                'avatar_url'   => $topFanRecord->sender->avatar_url,
                'fan_coins'    => (int) $topFanRecord->fan_coins,
                'formatted'    => Gift::formatCoins($topFanRecord->fan_coins),
            ];
        } else {
            // Check top liker from user_likes
            $topLiker = \App\Models\UserLike::where('user_id', $user->id)
                ->whereNotNull('sender_id')
                ->where('sender_id', '!=', $user->id)
                ->select('sender_id', DB::raw('SUM(likes_count) as total_likes'))
                ->groupBy('sender_id')
                ->orderBy('total_likes', 'desc')
                ->with('sender')
                ->first();

            if ($topLiker && $topLiker->sender) {
                $topFan = [
                    'id'           => $topLiker->sender->id,
                    'name'         => $topLiker->sender->display_name,
                    'avatar_url'   => $topLiker->sender->avatar_url,
                    'fan_coins'    => (int) $topLiker->total_likes * 10,
                    'formatted'    => (int) $topLiker->total_likes . ' Likes',
                ];
            } else {
                $topFan = null;
            }
        }

        // Charm Level dynamically calculated from configured admin level thresholds
        $charmLevel = \App\Models\CharmLevelSetting::calculateLevel($totalCoinsReceived);
        $totalLikes = (int) \App\Models\UserLike::where('user_id', $user->id)->sum('likes_count');
        $iLikeCount = (int) \App\Models\UserLike::where('sender_id', $user->id)->count();

        // Follow calculations
        $authViewer = $this->resolveUser($request);
        $isFollowing = false;
        if ($authViewer && $authViewer->id !== $user->id) {
            $isFollowing = \App\Models\UserFollow::where('user_id', $user->id)->where('follower_id', $authViewer->id)->exists();
        }
        $followersCount = \App\Models\UserFollow::where('user_id', $user->id)->count();
        $followingCount = \App\Models\UserFollow::where('follower_id', $user->id)->count();

        // Check if user is currently Live Streaming from Redis/Cache and active LiveStream record
        $isLiveCached = (bool) (\Illuminate\Support\Facades\Cache::get("user:{$user->id}:is_live") || \Illuminate\Support\Facades\Cache::get("user_is_live_{$user->id}"));
        $activeLiveStream = \App\Models\LiveStream::where('host_id', $user->id)
            ->whereIn('status', ['live', 'active'])
            ->latest()
            ->first();

        $isLive = $isLiveCached || !empty($activeLiveStream);
        $onlineStatus = $isLive ? 'in_live' : ($user->current_status ?? $user->online_status ?? ($user->is_online ? 'online' : 'offline'));
        $canCall = !$isLive && $user->is_online && !$user->is_busy;

        $realCoins = (int) ($user->coins ?? 0);
        $realDiamonds = (int) ($user->received_coins ?? $user->diamonds ?? 0);
        $realLikesReceived = (int) $totalLikes;
        $videoRate = (int) ($user->video_call_rate ?: 100);

        $liveRoom = $activeLiveStream ? $activeLiveStream->channel_name : null;
        $liveToken = ($isLive && $liveRoom) ? \App\Services\LiveKitService::generateFastToken($user, $liveRoom, false) : null;

        $freshUser = $user->fresh();
        $userArray = $freshUser ? $freshUser->toArray() : $user->toArray();
        $userArray['is_live'] = (bool) $isLive;
        $userArray['live_room'] = $liveRoom;
        $userArray['live_room_id'] = $liveRoom;
        $userArray['live_token'] = $liveToken;
        $userArray['coins'] = $realCoins;
        $userArray['diamonds'] = $realDiamonds;
        $userArray['received_coins'] = $realDiamonds;
        $userArray['likes_received'] = $realLikesReceived;
        $userArray['followers_count'] = $followersCount;
        $userArray['following_count'] = $followingCount;
        $userArray['my_gems'] = $realCoins;
        $userArray['gems'] = $realCoins;
        $userArray['beans'] = $realDiamonds;
        $userArray['beans_central'] = $realDiamonds;

        return response()->json([
            'status'       => true,
            'success'      => true,
            'is_live'      => (bool) $isLive,
            'live_room'    => $liveRoom,
            'live_room_id' => $liveRoom,
            'live_token'   => $liveToken,
            'data'   => [
                'id'                    => $user->id,
                'name'                  => $user->display_name,
                'user'                  => $userArray,
                'is_live'               => (bool) $isLive,
                'live_room'             => $liveRoom,
                'live_room_id'          => $liveRoom,
                'live_token'            => $liveToken,
                'coins'                 => $realCoins,
                'diamonds'              => $realDiamonds,
                'received_coins'        => $realDiamonds,
                'likes_received'        => $realLikesReceived,
                'followers_count'       => $followersCount,
                'following_count'       => $followingCount,
                'my_gems'               => $realCoins,
                'gems'                  => $realCoins,
                'beans'                 => $realDiamonds,
                'beans_central'         => $realDiamonds,
                'online_status'         => $onlineStatus,
                'current_status'        => $onlineStatus,
                'status_text'           => $isLive ? '🔴 In Live Streaming' : $user->status_text,
                'live_badge'            => [
                    'label'                => $isLive ? 'Live' : ($user->is_online ? 'Online' : 'Offline'),
                    'type'                 => $isLive ? 'live' : ($user->is_online ? 'online' : 'offline'),
                    'is_live'              => (bool) $isLive,
                    'is_online'            => (bool) $user->is_online,
                    'sound_wave_animation' => (bool) $isLive,
                    'equalizer_bars_count' => 3,
                    'badge_style'          => $isLive ? 'purple_gradient' : ($user->is_online ? 'glass_dark' : 'glass_subtle'),
                    'gradient_colors'      => $isLive ? ['#A855F7', '#EC4899'] : ['rgba(0,0,0,0.45)', 'rgba(0,0,0,0.45)'],
                    'dot_color'            => $isLive ? '#FFFFFF' : ($user->is_online ? '#22C55E' : '#9CA3AF'),
                    'has_dot'              => !$isLive,
                ],
                'action_button'         => [
                    'type'                 => $isLive ? 'join_live' : 'video_call',
                    'icon'                 => 'video_camera',
                    'is_live'              => (bool) $isLive,
                    'is_animating'         => (bool) $isLive,
                    'animation_type'       => $isLive ? 'pulsing_ripple' : 'none',
                    'gradient_colors'      => ['#8B5CF6', '#EC4899'],
                    'shape'                => 'notched_floating_circle',
                ],
                'can_call'              => $canCall,
                'can_video_call'        => $canCall,
                'call_button_mode'      => $isLive ? 'watch_live' : 'video_call',
                'call_button_text'      => $isLive ? 'Watch Live' : 'Video Call',
                'live_stream'           => $activeLiveStream ? [
                    'id'              => $activeLiveStream->id,
                    'room_id'         => (string) $activeLiveStream->id,
                    'room_name'       => $activeLiveStream->channel_name,
                    'channel_name'    => $activeLiveStream->channel_name,
                    'title'           => $activeLiveStream->title,
                    'cover_image_url' => $activeLiveStream->cover_image_url,
                    'viewer_count'    => (int) $activeLiveStream->viewer_count,
                    'likes_count'     => (int) ($activeLiveStream->likes_count ?? 0),
                    'livekit_url'     => config('services.livekit.url', env('LIVEKIT_URL', 'wss://chinchins.live/livekit')),
                    'status'          => 'live',
                ] : null,
                'is_following'          => $isFollowing,
                'interest_tags'         => $user->interest_tags,
                'speaking_languages'    => $user->speaking_languages,
                'country'               => $user->country ?: 'Bangladesh',
                'country_flag'          => $user->country_flag ?: '🇧🇩',
                'country_code'          => $user->country_code ?: 'BD',
                'display_age'           => $user->display_age,
                'display_level'         => $user->display_level,
                'charm_level'           => $charmLevel,
                'top_fan'               => $topFan,
                'video_call_rate'       => $videoRate,
                'video_call_rate_text'  => $videoRate . '/min',
                'i_like'                => $iLikeCount,
                'i_like_count'          => $iLikeCount,
                'like_me'               => $realLikesReceived,
                'like_me_count'         => $realLikesReceived,
                'likes'                 => [
                    'total_likes'     => $realLikesReceived,
                    'formatted_likes' => Gift::formatCoins($realLikesReceived),
                    'i_like'          => $iLikeCount,
                    'like_me'         => $realLikesReceived,
                    'likes_received'  => $realLikesReceived,
                ],
                'close_friends'         => [
                    'current' => 0,
                    'max'     => 3,
                    'label'   => '(0/3)',
                ],
                'gifts_count'           => $totalItemsCount,
                'gifts_total_coins'     => $totalCoinsReceived,
                'formatted_gifts_coins' => Gift::formatCoins($totalCoinsReceived),
                'summary'               => [
                    'total_unique_gifts' => count($formattedGifts),
                    'total_items_count'  => $totalItemsCount,
                    'total_coins'        => $totalCoinsReceived,
                    'formatted_coins'    => Gift::formatCoins($totalCoinsReceived),
                ],
                'profile_preview_gifts' => array_slice($formattedGifts, 0, 8),
                'gifts_received'        => array_slice($formattedGifts, 0, 8),
                'all_gifts_received'    => $formattedGifts,
            ],
        ]);
    }

    /**
     * Update user profile information.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function update(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json([
                'status'  => false,
                'message' => 'Unauthenticated. Please provide Bearer token in Authorization header or user_id.',
            ], 401);
        }

        $validator = Validator::make($request->all(), [
            'first_name'          => ['nullable', 'string', 'max:100'],
            'last_name'           => ['nullable', 'string', 'max:100'],
            'nickname'            => ['nullable', 'string', 'max:100'],
            'gender'              => ['nullable', 'string', 'in:female,male,other'],
            'age'                 => ['nullable', 'integer', 'min:18', 'max:120'],
            'country'             => ['nullable', 'string', 'max:100'],
            'city'                => ['nullable', 'string', 'max:100'],
            'introduction'        => ['nullable', 'string', 'max:2000'],
            'languages'           => ['nullable'],
            'tags'                => ['nullable'],
            'relationship_goal_id'=> ['nullable', 'integer', 'exists:relationship_goals,id'],
            'video_call_rate'     => ['nullable', 'integer', 'min:0'],
            'level'               => ['nullable', 'string', 'max:20'],
            'is_active'           => ['nullable', 'boolean'],
            'close_friends_count' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $data = [];

        if ($request->has('first_name')) {
            $data['first_name'] = trim($request->first_name);
        }
        if ($request->has('last_name')) {
            $data['last_name'] = trim($request->last_name);
        }
        if ($request->has('first_name') || $request->has('last_name')) {
            $fName = $data['first_name'] ?? $user->first_name;
            $lName = $data['last_name'] ?? $user->last_name;
            $data['name'] = trim($fName . ' ' . $lName);
        }
        if ($request->has('nickname')) {
            $data['nickname'] = trim($request->nickname);
        }
        if ($request->has('gender')) {
            $data['gender'] = $request->gender;
        }
        if ($request->has('age')) {
            $data['age'] = (int) $request->age;
        }
        if ($request->has('country')) {
            $data['country'] = trim($request->country);
            $data['country_flag'] = \App\Services\CountryService::toFlag($data['country']);
        }
        if ($request->has('city')) {
            $data['city'] = trim($request->city);
        }
        if ($request->has('introduction')) {
            $data['introduction'] = trim($request->introduction);
        }
        if ($request->has('video_call_rate')) {
            $data['video_call_rate'] = (int) $request->video_call_rate;
        }
        if ($request->has('level')) {
            $data['level'] = trim($request->level);
        }
        if ($request->has('is_active')) {
            $data['is_active'] = filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN);
        }
        if ($request->has('close_friends_count')) {
            $data['close_friends_count'] = (int) $request->close_friends_count;
        }
        if ($request->has('relationship_goal_id')) {
            $data['relationship_goal_id'] = $request->input('relationship_goal_id')
                ? (int) $request->input('relationship_goal_id')
                : null;
        }

        // Handle languages as array, JSON string, or comma-separated string (accepts speaking_languages or languages)
        if ($request->has('speaking_languages') || $request->has('languages')) {
            $languages = $request->input('speaking_languages', $request->input('languages'));
            if (is_string($languages)) {
                $decoded = json_decode($languages, true);
                $languages = is_array($decoded) ? $decoded : array_map('trim', explode(',', $languages));
            }
            $data['languages'] = array_values(array_filter((array) $languages));
        }

        // Handle tags as array, JSON string, or comma-separated string (accepts interest_tags or tags)
        if ($request->has('interest_tags') || $request->has('tags')) {
            $tags = $request->input('interest_tags', $request->input('tags'));
            if (is_string($tags)) {
                $decoded = json_decode($tags, true);
                $tags = is_array($decoded) ? $decoded : array_map('trim', explode(',', $tags));
            }
            $data['tags'] = array_values(array_filter((array) $tags));
        }

        $user->update($data);

        return response()->json([
            'status'  => true,
            'message' => 'Profile updated successfully',
            'data'    => [
                'user' => $user->fresh(),
            ],
        ]);
    }

    /**
     * Helper to store an image in public/uploads folder.
     *
     * @param mixed $input (UploadedFile or Base64 string)
     * @param int|string $userId
     * @param string $folder ('avatar', 'cover', 'gallery')
     * @param string $prefix
     * @return string|null Relative path like 'uploads/profiles/4/avatar/avatar_xxx.jpg'
     */
    protected function storeImageInput($input, $userId, string $folder = 'gallery', string $prefix = 'img'): ?string
    {
        if (empty($input)) {
            return null;
        }

        $uploadDir = public_path('uploads/profile');
        if (!file_exists($uploadDir)) {
            @mkdir($uploadDir, 0777, true);
        }
        @chmod($uploadDir, 0777);

        // 1. If it's an UploadedFile
        if ($input instanceof \Illuminate\Http\UploadedFile) {
            if (!$input->isValid()) {
                return null;
            }
            $ext = strtolower($input->getClientOriginalExtension() ?: 'jpg');
            if ($ext === 'jpeg') $ext = 'jpg';
            $filename = $prefix . '_' . $userId . '_' . time() . '_' . Str::random(6) . '.' . $ext;
            $destination = $uploadDir . DIRECTORY_SEPARATOR . $filename;
            
            if (@copy($input->getRealPath(), $destination) || @move_uploaded_file($input->getPathname(), $destination) || $input->move($uploadDir, $filename)) {
                return 'uploads/profile/' . $filename;
            }
            return 'uploads/profile/' . $filename;
        }

        // 2. If it's a Base64 string
        if (is_string($input) && (str_starts_with($input, 'data:image') || strlen($input) > 100)) {
            $data = $input;
            $ext = 'jpg';

            if (preg_match('/^data:image\/(\w+);base64,/', $data, $matches)) {
                $ext = strtolower($matches[1]);
                if ($ext === 'jpeg') $ext = 'jpg';
                $data = substr($data, strpos($data, ',') + 1);
            }

            $decoded = base64_decode(str_replace(' ', '+', $data));
            if ($decoded !== false && strlen($decoded) > 0) {
                $filename = $prefix . '_' . $userId . '_' . time() . '_' . Str::random(6) . '.' . $ext;
                $destination = $uploadDir . DIRECTORY_SEPARATOR . $filename;
                @file_put_contents($destination, $decoded);
                return 'uploads/profile/' . $filename;
            }
        }

        return null;
    }

    /**
     * Helper to safely delete an uploaded file from disk.
     *
     * @param string|null $path
     */
    protected function deleteUploadedFile(?string $path): void
    {
        if (empty($path)) {
            return;
        }

        $path = str_replace('\\', '/', trim($path));
        $pathOnly = parse_url($path, PHP_URL_PATH) ?? $path;
        $cleanPath = ltrim($pathOnly, '/');
        $filename = basename($cleanPath);

        $candidates = [
            public_path($cleanPath),
            public_path('uploads/' . str_replace('uploads/', '', $cleanPath)),
            public_path('uploads/profile/' . $filename),
            public_path('uploads/profiles/' . $filename),
        ];

        foreach ($candidates as $candidate) {
            if (file_exists($candidate) && is_file($candidate)) {
                @unlink($candidate);
            }
        }

        // Legacy storage check
        if (str_starts_with($cleanPath, 'storage/')) {
            $storageClean = substr($cleanPath, 8);
            if (Storage::disk('public')->exists($storageClean)) {
                Storage::disk('public')->delete($storageClean);
            }
        }
    }

    /**
     * Upload single or multiple gallery photos.
     * Keeps gallery photos isolated to gallery_images.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function uploadPhotos(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json([
                'status'  => false,
                'message' => 'Unauthenticated. Please provide Bearer token in Authorization header or user_id.',
            ], 401);
        }

        $rawInputs = [];

        // Check various parameter aliases for single or multi upload
        if ($request->hasFile('photo')) {
            $rawInputs[] = $request->file('photo');
        }
        if ($request->hasFile('image')) {
            $rawInputs[] = $request->file('image');
        }
        if ($request->hasFile('file')) {
            $rawInputs[] = $request->file('file');
        }
        if ($request->hasFile('photos')) {
            $files = is_array($request->file('photos')) ? $request->file('photos') : [$request->file('photos')];
            foreach ($files as $file) {
                if ($file && $file->isValid()) $rawInputs[] = $file;
            }
        }
        if ($request->hasFile('images')) {
            $files = is_array($request->file('images')) ? $request->file('images') : [$request->file('images')];
            foreach ($files as $file) {
                if ($file && $file->isValid()) $rawInputs[] = $file;
            }
        }
        if ($request->hasFile('gallery')) {
            $files = is_array($request->file('gallery')) ? $request->file('gallery') : [$request->file('gallery')];
            foreach ($files as $file) {
                if ($file && $file->isValid()) $rawInputs[] = $file;
            }
        }

        // Base64 inputs
        if ($request->filled('photo_base64')) {
            $rawInputs[] = $request->input('photo_base64');
        }
        if ($request->filled('image_base64')) {
            $rawInputs[] = $request->input('image_base64');
        }
        if ($request->filled('images_base64')) {
            $b64s = (array) $request->input('images_base64');
            foreach ($b64s as $b) {
                if ($b) $rawInputs[] = $b;
            }
        }
        if ($request->filled('photos_base64')) {
            $b64s = (array) $request->input('photos_base64');
            foreach ($b64s as $b) {
                if ($b) $rawInputs[] = $b;
            }
        }

        if (empty($rawInputs)) {
            return response()->json([
                'status'  => false,
                'message' => 'No image files were provided for upload. Please send files via photos[], images[], photo, or image.',
            ], 422);
        }

        try {
            $currentGallery = is_array($user->gallery_images) ? $user->gallery_images : [];
            $newStoredPaths = [];

            foreach ($rawInputs as $input) {
                $path = $this->storeImageInput($input, $user->id, 'gallery', 'gallery');
                if ($path) {
                    $newStoredPaths[] = $path;
                    $currentGallery[] = $path;
                }
            }

            // Remove duplicates and keep clean array
            $currentGallery = array_values(array_unique($currentGallery));

            $user->update([
                'gallery_images' => $currentGallery,
            ]);

            $freshUser = $user->fresh();

            return response()->json([
                'status'     => true,
                'message'    => count($newStoredPaths) . ' photo(s) uploaded successfully',
                'data'       => [
                    'uploaded_paths'     => $newStoredPaths,
                    'gallery_images'     => $freshUser->gallery_images,
                    'gallery_image_urls' => $freshUser->gallery_image_urls,
                    'photos'             => $freshUser->gallery_image_urls,
                    'user'               => $freshUser,
                ],
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Failed to upload photos: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Upload or edit dedicated Avatar photo.
     * Keeps Avatar strictly isolated to the user's avatar.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function uploadAvatar(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json([
                'status'  => false,
                'message' => 'Unauthenticated. Please provide Bearer token in Authorization header or user_id.',
            ], 401);
        }

        $input = $request->file('avatar') 
              ?? $request->file('photo') 
              ?? $request->file('image') 
              ?? $request->file('profile_picture')
              ?? $request->file('file')
              ?? $request->input('avatar_base64')
              ?? $request->input('image_base64')
              ?? $request->input('photo_base64')
              ?? $request->input('avatar');

        if (empty($input)) {
            return response()->json([
                'status'  => false,
                'message' => 'No valid avatar image file provided. Field can be avatar, photo, image, profile_picture, or avatar_base64.',
            ], 422);
        }

        try {
            // Delete old avatar from disk
            if (!empty($user->avatar)) {
                $this->deleteUploadedFile($user->avatar);
            }

            $path = $this->storeImageInput($input, $user->id, 'avatar', 'avatar');

            if (!$path) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Could not process the uploaded avatar image file.',
                ], 422);
            }

            $user->update([
                'avatar' => $path,
            ]);

            $freshUser = $user->fresh();

            return response()->json([
                'status'  => true,
                'message' => 'Avatar updated successfully',
                'data'    => [
                    'avatar'          => $freshUser->avatar,
                    'avatar_url'      => $freshUser->avatar_url,
                    'profile_picture' => $freshUser->avatar_url,
                    'user'            => $freshUser,
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Failed to upload avatar: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete Avatar photo cleanly.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function deleteAvatar(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json([
                'status'  => false,
                'message' => 'Unauthenticated. Please provide Bearer token in Authorization header or user_id.',
            ], 401);
        }

        try {
            if (!empty($user->avatar)) {
                $this->deleteUploadedFile($user->avatar);
            }
            $user->update(['avatar' => null]);

            $freshUser = $user->fresh();

            return response()->json([
                'status'  => true,
                'message' => 'Avatar removed successfully',
                'data'    => [
                    'avatar'          => null,
                    'avatar_url'      => null,
                    'profile_picture' => null,
                    'user'            => $freshUser,
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Failed to delete avatar: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Upload or edit dedicated Cover Photo.
     * Keeps Cover Photo strictly isolated.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function uploadCover(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json([
                'status'  => false,
                'message' => 'Unauthenticated. Please provide Bearer token in Authorization header or user_id.',
            ], 401);
        }

        $input = $request->file('cover_photo') 
              ?? $request->file('cover') 
              ?? $request->file('photo') 
              ?? $request->file('image')
              ?? $request->file('file')
              ?? $request->input('cover_base64')
              ?? $request->input('cover_photo_base64')
              ?? $request->input('cover');

        if (empty($input)) {
            return response()->json([
                'status'  => false,
                'message' => 'No valid cover photo file provided. Field can be cover_photo, cover, photo, or image.',
            ], 422);
        }

        try {
            // Delete old cover from disk
            if (!empty($user->cover_photo)) {
                $this->deleteUploadedFile($user->cover_photo);
            }

            $path = $this->storeImageInput($input, $user->id, 'cover', 'cover');

            if (!$path) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Could not process the uploaded cover photo file.',
                ], 422);
            }

            $user->update([
                'cover_photo' => $path,
            ]);

            $freshUser = $user->fresh();

            return response()->json([
                'status'  => true,
                'message' => 'Cover photo updated successfully',
                'data'    => [
                    'cover_photo'     => $freshUser->cover_photo,
                    'cover_photo_url' => $freshUser->cover_photo_url,
                    'user'            => $freshUser,
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Failed to upload cover: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete Cover Photo cleanly.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function deleteCover(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json([
                'status'  => false,
                'message' => 'Unauthenticated. Please provide Bearer token in Authorization header or user_id.',
            ], 401);
        }

        try {
            if (!empty($user->cover_photo)) {
                $this->deleteUploadedFile($user->cover_photo);
            }
            $user->update(['cover_photo' => null]);

            $freshUser = $user->fresh();

            return response()->json([
                'status'  => true,
                'message' => 'Cover photo removed successfully',
                'data'    => [
                    'cover_photo'     => null,
                    'cover_photo_url' => null,
                    'user'            => $freshUser,
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Failed to delete cover: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete a single photo from gallery with flexible matching.
     * Accepts photo, image, url, photo_url, image_url, path, filename, src, id, or index.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function deletePhoto(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json([
                'status'  => false,
                'message' => 'Unauthenticated. Please provide Bearer token in Authorization header or user_id.',
            ], 401);
        }

        $target = $request->input('photo') 
               ?? $request->input('image') 
               ?? $request->input('url') 
               ?? $request->input('photo_url') 
               ?? $request->input('image_url') 
               ?? $request->input('path') 
               ?? $request->input('filename') 
               ?? $request->input('src')
               ?? $request->input('id');

        $index = $request->input('index');

        if ($target === null && $index === null) {
            return response()->json([
                'status'  => false,
                'message' => 'Please provide the photo path, URL, filename, or index to delete.',
            ], 422);
        }

        try {
            $currentGallery = is_array($user->gallery_images) ? $user->gallery_images : [];
            $updatedGallery = [];
            $deletedCount = 0;

            // 1. If index is provided (e.g. index = 0, 1, 2...)
            if ($index !== null && is_numeric($index) && isset($currentGallery[(int)$index])) {
                $idx = (int) $index;
                foreach ($currentGallery as $i => $item) {
                    if ($i === $idx) {
                        $this->deleteUploadedFile($item);
                        $deletedCount++;
                    } else {
                        $updatedGallery[] = $item;
                    }
                }
            } else {
                // 2. Target string matching
                $targetStr = str_replace('\\', '/', trim((string) $target));
                $targetPathOnly = ltrim(parse_url($targetStr, PHP_URL_PATH) ?? $targetStr, '/');
                $targetFilename = basename($targetPathOnly);

                foreach ($currentGallery as $item) {
                    $itemStr = str_replace('\\', '/', trim((string) $item));
                    $itemPathOnly = ltrim(parse_url($itemStr, PHP_URL_PATH) ?? $itemStr, '/');
                    $itemFilename = basename($itemPathOnly);

                    $isMatch = ($itemStr === $targetStr)
                            || ($itemPathOnly === $targetPathOnly)
                            || ($itemFilename === $targetFilename)
                            || (str_ends_with($targetPathOnly, $itemPathOnly))
                            || (str_ends_with($itemPathOnly, $targetPathOnly));

                    if ($isMatch && $deletedCount === 0) {
                        $this->deleteUploadedFile($item);
                        $deletedCount++;
                    } else {
                        $updatedGallery[] = $item;
                    }
                }
            }

            $user->update([
                'gallery_images' => array_values($updatedGallery),
            ]);

            $freshUser = $user->fresh();

            return response()->json([
                'status'  => true,
                'message' => 'Photo deleted successfully',
                'data'    => [
                    'deleted'            => $deletedCount > 0,
                    'gallery_images'     => $freshUser->gallery_images,
                    'gallery_image_urls' => $freshUser->gallery_image_urls,
                    'photos'             => $freshUser->gallery_image_urls,
                    'user'               => $freshUser,
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Failed to delete photo: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update/Reorder Gallery array.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function updateGallery(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json([
                'status'  => false,
                'message' => 'Unauthenticated. Please provide Bearer token in Authorization header or user_id.',
            ], 401);
        }

        try {
            $photos = $request->input('photos', $request->input('gallery', []));

            if (!is_array($photos)) {
                if (is_string($photos)) {
                    $decoded = json_decode($photos, true);
                    $photos = is_array($decoded) ? $decoded : array_map('trim', explode(',', $photos));
                } else {
                    $photos = [];
                }
            }

            $cleanList = [];
            foreach ($photos as $p) {
                $pStr = str_replace('\\', '/', trim((string) $p));
                $pathOnly = ltrim(parse_url($pStr, PHP_URL_PATH) ?? $pStr, '/');
                $cleanList[] = $pathOnly;
            }

            $user->update([
                'gallery_images' => array_values(array_unique($cleanList)),
            ]);

            $freshUser = $user->fresh();

            return response()->json([
                'status'  => true,
                'message' => 'Gallery updated successfully',
                'data'    => [
                    'gallery_images'     => $freshUser->gallery_images,
                    'gallery_image_urls' => $freshUser->gallery_image_urls,
                    'photos'             => $freshUser->gallery_image_urls,
                    'user'               => $freshUser,
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Failed to update gallery: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Clear all photos in gallery.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function clearGallery(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json([
                'status'  => false,
                'message' => 'Unauthenticated. Please provide Bearer token in Authorization header or user_id.',
            ], 401);
        }

        try {
            $currentGallery = is_array($user->gallery_images) ? $user->gallery_images : [];
            foreach ($currentGallery as $item) {
                $this->deleteUploadedFile($item);
            }

            $user->update([
                'gallery_images' => [],
            ]);

            $freshUser = $user->fresh();

            return response()->json([
                'status'  => true,
                'message' => 'All gallery photos cleared',
                'data'    => [
                    'gallery_images'     => [],
                    'gallery_image_urls' => [],
                    'photos'             => [],
                    'user'               => $freshUser,
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Failed to clear gallery: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Toggle or set active online status.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function toggleStatus(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json([
                'status'  => false,
                'message' => 'Unauthenticated. Please provide Bearer token in Authorization header or user_id.',
            ], 401);
        }

        try {
            if ($request->has('is_active')) {
                $user->is_active = filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN);
            } else {
                $user->is_active = !$user->is_active;
            }

            $user->save();

            return response()->json([
                'status'  => true,
                'message' => 'Status updated to ' . ($user->is_active ? 'Active' : 'Offline'),
                'data'    => [
                    'is_active'   => $user->is_active,
                    'is_online'   => $user->is_active,
                    'status_text' => $user->is_active ? 'Online' : 'Offline',
                    'status'      => $user->is_active ? 'Active' : 'Offline',
                    'user'        => $user->fresh(),
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Failed to update status: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get real list of users for "Likes & Fans" screen (I Like / Like Me).
     * GET /api/likes?type=i_like or GET /api/likes?type=like_me
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getLikesList(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json([
                'status'  => false,
                'message' => 'Unauthenticated.',
                'data'    => [],
                'users'   => [],
            ], 401);
        }

        $type = $request->input('type', 'i_like'); // 'i_like' or 'like_me'

        if ($type === 'like_me') {
            // Streamers / Users who liked me
            $likeRecords = \App\Models\UserLike::where('user_id', $user->id)
                ->whereNotNull('sender_id')
                ->where('sender_id', '!=', $user->id)
                ->with('sender')
                ->select('sender_id', DB::raw('SUM(likes_count) as total_likes'), DB::raw('MAX(updated_at) as last_liked_at'))
                ->groupBy('sender_id')
                ->orderByDesc('last_liked_at')
                ->get();

            $targetUsers = $likeRecords->map(fn($r) => $r->sender)->filter();
        } else {
            // Streamers / Users I liked
            $likeRecords = \App\Models\UserLike::where('sender_id', $user->id)
                ->whereNotNull('user_id')
                ->where('user_id', '!=', $user->id)
                ->with('user')
                ->select('user_id', DB::raw('SUM(likes_count) as total_likes'), DB::raw('MAX(updated_at) as last_liked_at'))
                ->groupBy('user_id')
                ->orderByDesc('last_liked_at')
                ->get();

            $targetUsers = $likeRecords->map(fn($r) => $r->user)->filter();
        }

        $formatted = $targetUsers->values()->map(function ($u) {
            $videoRate = (int) ($u->video_call_rate ?: 1800);
            return [
                'id'                 => $u->id,
                'account_id'         => $u->account_id ?: (string) $u->id,
                'name'               => $u->display_name,
                'display_name'       => $u->display_name,
                'nickname'           => $u->nickname ?: $u->display_name,
                'avatar'             => $u->avatar_url,
                'avatar_url'         => $u->avatar_url,
                'gender'             => $u->gender ?: 'female',
                'age'                => $u->display_age,
                'display_age'        => $u->display_age,
                'level'              => $u->display_level,
                'display_level'      => $u->display_level,
                'country'            => $u->country ?: 'Bangladesh',
                'country_code'       => $u->country_code ?: 'BD',
                'country_flag'       => $u->country_flag ?: '🇧🇩',
                'city'               => $u->city ?: 'Dhaka',
                'is_active'          => (bool) $u->is_active,
                'is_online'          => true,
                'is_verified'        => (bool) $u->is_verified,
                'video_call_rate'    => $videoRate,
                'rate_per_minute'    => $videoRate,
                'introduction'       => $u->introduction ?: 'Welcome to my live room!',
                'interest_tags'      => $u->interest_tags,
                'speaking_languages' => $u->speaking_languages,
            ];
        });

        return response()->json([
            'status'  => true,
            'message' => count($formatted) . ' users loaded successfully.',
            'data'    => [
                'type'   => $type,
                'count'  => count($formatted),
                'users'  => $formatted,
            ],
            'users'   => $formatted,
            'count'   => count($formatted),
        ]);
    }

    /**
     * Public list of active Relationship Goals.
     * GET /api/relationship-goals
     */
    public function getRelationshipGoals(): JsonResponse
    {
        $goals = \App\Models\RelationshipGoal::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'icon', 'title', 'description']);

        return response()->json([
            'status' => true,
            'data'   => $goals,
            'goals'  => $goals,
        ]);
    }
}
