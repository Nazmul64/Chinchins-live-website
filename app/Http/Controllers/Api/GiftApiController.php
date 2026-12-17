<?php

namespace App\Http\Controllers\Api;

use App\Events\LiveGiftSentEvent;
use App\Http\Controllers\Controller;
use App\Models\CharmLevelSetting;
use App\Models\CoinTransaction;
use App\Models\Gift;
use App\Models\GiftTransaction;
use App\Models\Notification;
use App\Models\User;
use App\Models\UserGift;
use App\Models\UserLike;
use App\Models\Wallet;
use App\Services\PushNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class GiftApiController extends Controller
{
    /**
     * Resolve the requesting user from Sanctum token, header, or user_id fallback.
     */
    protected function resolveUser(Request $request): ?User
    {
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

        if ($request->user('sanctum')) {
            return $request->user('sanctum');
        }

        if ($request->user()) {
            return $request->user();
        }

        $headerUserId = $request->header('X-User-Id') 
                     ?? $request->header('User-Id') 
                     ?? $request->header('user-id') 
                     ?? $request->header('userId');

        if ($headerUserId) {
            $u = User::find($headerUserId) ?? User::where('account_id', $headerUserId)->first();
            if ($u) return $u;
        }

        $idParam = $request->input('sender_id') ?? $request->input('user_id') ?? $request->input('userId') ?? $request->input('id');
        if ($idParam) {
            $u = User::find($idParam) ?? User::where('account_id', $idParam)->first();
            if ($u) return $u;
        }

        return null;
    }

    /**
     * Standard Gift list index endpoint (Full Image URLs & Model attributes).
     * GET /api/gifts/index or GET /api/gifts or GET /api/gifts/active
     */
    public function index(Request $request): JsonResponse
    {
        return $this->getActiveGifts();
    }

    /**
     * Get active gifts cached in memory (Zero DB Hits).
     * GET /api/gifts/active or GET /api/gifts
     */
    public function getActiveGifts(): JsonResponse
    {
        $gifts = \Illuminate\Support\Facades\Cache::rememberForever('active_app_gifts', function () {
            return Gift::where('is_active', true)
                ->orderBy('sort_order', 'asc')
                ->orderBy('coin_price', 'asc')
                ->orderBy('coins', 'asc')
                ->get()
                ->map(function ($g) {
                    $icon = $g->image ?: ($g->image_url ?: ($g->icon_url ?: url('uploads/gifts/diamond_ring_gift.png')));
                    $anim = $g->animation_full_url ?: ($g->animation_url ?: ($g->file_url ?: $icon));
                    return [
                        'id'                  => $g->id,
                        'name'                => $g->name,
                        'slug'                => $g->slug,
                        'coins'               => (int) ($g->coins ?: $g->coin_price),
                        'coin_price'          => (int) ($g->coin_price ?: $g->coins),
                        'image'               => $icon,
                        'image_url'           => $icon,
                        'icon_url'            => $icon,
                        'png_url'             => $g->png_url,
                        'svg_url'             => $g->svg_url,
                        'animation_url'       => $anim,
                        'animation_asset_url' => $anim,
                        'file_url'            => $anim,
                        'format'              => $g->format ?: ($g->animation_type ?: 'svga'),
                        'animation_type'      => $g->animation_type ?: ($g->format ?: 'svga'),
                        'display_type'        => $g->display_type ?: ($g->is_broadcast ? 'fullscreen' : 'bubble'),
                        'category'            => $g->category ?: 'all',
                        'is_active'           => (bool) $g->is_active,
                        'is_broadcast'        => (bool) $g->is_broadcast,
                        'badge'               => $g->badge,
                    ];
                });
        });

        return response()->json([
            'success' => true,
            'status'  => true,
            'message' => 'Active gifts loaded successfully',
            'data'    => $gifts,
            'gifts'   => $gifts,
        ]);
    }

    /**
     * Get active gifts with 24-hour Redis / In-Memory caching (Zero DB Hits, < 1ms response).
     * GET /api/gifts
     */
    public function getGifts(): JsonResponse
    {
        return $this->getActiveGifts();
    }

    /**
     * 1. Get Gift Catalog (Store of gifts to send in live, calls, chat, profile - 24hr Cache).
     */
    public function getCatalog(Request $request): JsonResponse
    {
        $category = $request->filled('category') ? strtolower(trim($request->category)) : 'all';
        $sender = $this->resolveUser($request);

        $catalogData = \Illuminate\Support\Facades\Cache::remember('api_gifts_catalog_data_' . $category, 86400, function () use ($category) {
            $query = Gift::where('is_active', true)->orderBy('sort_order')->orderBy('coins', 'desc');

            if ($category !== 'all') {
                $query->where('category', $category);
            }

            $gifts = $query->get();

            $catCounts = Gift::where('is_active', true)
                ->select('category', DB::raw('count(*) as count'))
                ->groupBy('category')
                ->pluck('count', 'category')
                ->toArray();

            $categoryDefinitions = [
                ['key' => 'all',       'label' => 'All',        'emoji' => '🎁', 'icon' => 'fa-gift',                'color' => '#64748b'],
                ['key' => 'hot',       'label' => 'Hot',        'emoji' => '🔥', 'icon' => 'fa-fire',                'color' => '#f43f5e'],
                ['key' => 'lucky',     'label' => 'Lucky',      'emoji' => '🍀', 'icon' => 'fa-clover',              'color' => '#10b981'],
                ['key' => 'svip',      'label' => 'SVIP',       'emoji' => '👑', 'icon' => 'fa-crown',               'color' => '#f59e0b'],
                ['key' => 'intimacy',  'label' => 'Intimacy',   'emoji' => '💖', 'icon' => 'fa-heart',               'color' => '#ec4899'],
                ['key' => 'wealth',    'label' => 'Wealth',     'emoji' => '💰', 'icon' => 'fa-coins',               'color' => '#eab308'],
                ['key' => 'festival',  'label' => 'Festival',   'emoji' => '🎉', 'icon' => 'fa-champagne-glasses',   'color' => '#8b5cf6'],
                ['key' => 'bag',       'label' => 'Bag',        'emoji' => '🎒', 'icon' => 'fa-bag-shopping',        'color' => '#06b6d4'],
                ['key' => 'popular',   'label' => 'Popular',    'emoji' => '⭐', 'icon' => 'fa-star',                'color' => '#3b82f6'],
                ['key' => 'romantic',  'label' => 'Romantic',   'emoji' => '💕', 'icon' => 'fa-heart-circle-bolt',   'color' => '#fb7185'],
                ['key' => 'luxury',    'label' => 'Luxury',     'emoji' => '💎', 'icon' => 'fa-gem',                 'color' => '#6366f1'],
                ['key' => 'effects',   'label' => 'Effects/3D', 'emoji' => '⚡', 'icon' => 'fa-bolt',                'color' => '#14b8a6'],
                ['key' => 'vip',       'label' => 'VIP',        'emoji' => '🌟', 'icon' => 'fa-award',               'color' => '#a855f7'],
            ];

            $categoriesList = [];
            $totalActive = Gift::where('is_active', true)->count();

            foreach ($categoryDefinitions as $def) {
                $key = $def['key'];
                $cnt = $key === 'all' ? $totalActive : ($catCounts[$key] ?? 0);
                $categoriesList[] = array_merge($def, [
                    'count'     => $cnt,
                    'is_active' => $category === $key,
                ]);
            }

            return [
                'categories'         => array_merge(['all' => $totalActive], $catCounts),
                'categories_list'    => $categoriesList,
                'selected_category'  => $category,
                'multipliers'        => [1, 10, 66, 99, 520, 1314],
                'default_multiplier' => 1,
                'recharge_url'       => '/api/recharge/modal-data',
                'total_gifts'        => $gifts->count(),
                'gifts'              => $gifts,
            ];
        });

        $etag = '"' . md5(json_encode($catalogData)) . '"';
        if ($request->header('If-None-Match') === $etag) {
            return response()->json(null, 304)->withHeaders([
                'ETag'          => $etag,
                'Cache-Control' => 'public, max-age=3600, stale-while-revalidate=86400',
            ]);
        }

        return response()->json([
            'status'  => true,
            'message' => 'Gifts catalog loaded successfully.',
            'data'    => array_merge($catalogData, [
                'user_balance' => [
                    'coins'           => $sender ? (int) $sender->coins : 0,
                    'formatted_coins' => $sender ? Gift::formatCoins($sender->coins) : '0',
                ],
            ]),
        ], 200)->withHeaders([
            'ETag'          => $etag,
            'Cache-Control' => 'public, max-age=3600, stale-while-revalidate=86400',
        ]);
    }

    /**
     * 2. Get User's Received Gifts (For Profile Screen Card & Full Screen Gifts Received Page).
     */
    public function getUserReceivedGifts(Request $request, ?string $id = null): JsonResponse
    {
        $targetId = $id ?: ($request->input('user_id') ?? $request->input('id'));
        if ($targetId === null || $targetId === 'me') {
            $user = $this->resolveUser($request) ?? User::first();
        } else {
            $user = User::where('id', $targetId)->orWhere('account_id', $targetId)->first();
        }

        if (!$user) {
            return response()->json([
                'status'  => false,
                'message' => 'User not found.',
            ], 404);
        }

        // Aggregate gifts received by this user from UserGift and GiftTransaction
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
                'id'                   => (string) $gift->id,
                'gift_id'              => $gift->id,
                'name'                 => $gift->name,
                'gift_name'            => $gift->name,
                'category'             => $gift->category,
                'image'                => $gift->image,
                'image_url'            => $gift->image_url,
                'icon_url'             => $gift->icon_url ?: $gift->image_url,
                'png_url'              => $gift->png_url,
                'svg_url'              => $gift->svg_url,
                'animation_url'        => $gift->animation_full_url,
                'animation_type'       => $gift->animation_type,
                'coins'                => $coinsPerUnit,
                'coin_price'           => $coinsPerUnit,
                'formatted_coins'      => Gift::formatCoins($coinsPerUnit),
                'count'                => $qty,
                'quantity'             => $qty,
                'count_label'          => 'x' . $qty,
                'total_coins'          => $totalCoins,
                'formatted_total'      => Gift::formatCoins($totalCoins),
                'badge'                => $gift->badge,
            ];
        }

        // Top Fan calculation
        $topFanRecord = UserGift::where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                  ->orWhere('receiver_id', $user->id);
            })
            ->whereNotNull('sender_id')
            ->where('sender_id', '!=', $user->id)
            ->select('sender_id', DB::raw('SUM(COALESCE(total_coins, coin_amount, 0)) as fan_coins'), DB::raw('SUM(COALESCE(quantity, 1)) as gifts_count'))
            ->groupBy('sender_id')
            ->orderBy('fan_coins', 'desc')
            ->with('sender')
            ->first();

        if (!$topFanRecord) {
            $topFanRecord = \App\Models\GiftTransaction::where('receiver_id', $user->id)
                ->whereNotNull('sender_id')
                ->where('sender_id', '!=', $user->id)
                ->select('sender_id', DB::raw('SUM(COALESCE(coins_spent, total_coins, 0)) as fan_coins'), DB::raw('SUM(COALESCE(quantity, 1)) as gifts_count'))
                ->groupBy('sender_id')
                ->orderBy('fan_coins', 'desc')
                ->with('sender')
                ->first();
        }

        $topFan = null;
        if ($topFanRecord && $topFanRecord->sender) {
            $topFan = [
                'id'           => $topFanRecord->sender->id,
                'account_id'   => $topFanRecord->sender->account_id,
                'name'         => $topFanRecord->sender->display_name,
                'avatar_url'   => $topFanRecord->sender->avatar_url,
                'fan_coins'    => (int) $topFanRecord->fan_coins,
                'formatted'    => Gift::formatCoins($topFanRecord->fan_coins),
                'crown'        => 'gold',
                'badge_icon'   => 'crown',
            ];
        } else {
            // Check top liker from user_likes
            $topLiker = UserLike::where('user_id', $user->id)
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
                    'account_id'   => $topLiker->sender->account_id,
                    'name'         => $topLiker->sender->display_name,
                    'avatar_url'   => $topLiker->sender->avatar_url,
                    'fan_coins'    => (int) $topLiker->total_likes * 10,
                    'formatted'    => (int) $topLiker->total_likes . ' Likes',
                    'crown'        => 'gold',
                    'badge_icon'   => 'crown',
                ];
            } else {
                $topFan = null;
            }
        }

        // Charm Level dynamically calculated from configured admin level thresholds
        $charmLevel = CharmLevelSetting::calculateLevel($totalCoinsReceived);

        // Total Likes received
        $totalLikes = (int) UserLike::where('user_id', $user->id)->sum('likes_count');

        return response()->json([
            'status'               => true,
            'message'              => 'User gifts loaded successfully.',
            'total_received_coins' => $totalCoinsReceived,
            'gifts'                => $formattedGifts,
            'data'                 => [
                'user' => [
                    'id'           => $user->id,
                    'account_id'   => $user->account_id,
                    'display_name' => $user->display_name,
                    'avatar_url'   => $user->avatar_url,
                    'coins'        => $user->coins,
                ],
                'charm_level'          => $charmLevel,
                'top_fan'              => $topFan,
                'likes'                => [
                    'total_likes'     => $totalLikes,
                    'formatted_likes' => Gift::formatCoins($totalLikes),
                ],
                'summary'              => [
                    'total_unique_gifts' => count($formattedGifts),
                    'total_items_count'  => $totalItemsCount,
                    'total_coins'        => $totalCoinsReceived,
                    'formatted_coins'    => Gift::formatCoins($totalCoinsReceived),
                ],
                'profile_preview_gifts' => array_slice($formattedGifts, 0, 8),
                'gifts_received'        => $formattedGifts,
            ],
        ]);
    }

    /**
     * 3. Get Top Fans Leaderboard for a Host (When user taps on Top Fans).
     */
    public function getTopFans(Request $request, ?string $id = null): JsonResponse
    {
        if ($id === null || $id === 'me') {
            $user = $this->resolveUser($request) ?? User::first();
        } else {
            $user = User::where('id', $id)->orWhere('account_id', $id)->first();
        }

        if (!$user) {
            return response()->json(['status' => false, 'message' => 'User not found.'], 404);
        }

        $fanRecords = UserGift::where('user_id', $user->id)
            ->whereNotNull('sender_id')
            ->where('sender_id', '!=', $user->id)
            ->select('sender_id', DB::raw('SUM(total_coins) as fan_coins'), DB::raw('SUM(quantity) as gifts_count'))
            ->groupBy('sender_id')
            ->orderBy('fan_coins', 'desc')
            ->with('sender')
            ->take(50)
            ->get();

        $topFansList = [];
        $rank = 1;

        foreach ($fanRecords as $record) {
            if (!$record->sender) continue;

            $crown = $rank === 1 ? 'gold' : ($rank === 2 ? 'silver' : ($rank === 3 ? 'bronze' : null));
            $topFansList[] = [
                'rank'            => $rank,
                'user_id'         => $record->sender->id,
                'account_id'      => $record->sender->account_id,
                'display_name'    => $record->sender->display_name,
                'avatar_url'      => $record->sender->avatar_url,
                'gender'          => $record->sender->gender,
                'total_coins'     => (int) $record->fan_coins,
                'formatted_coins' => Gift::formatCoins($record->fan_coins),
                'gifts_count'     => (int) $record->gifts_count,
                'crown_type'      => $crown,
                'badge'           => $rank <= 3 ? "Top #{$rank}" : "#{$rank}",
            ];
            $rank++;
        }

        // Also include Top Fans from likes if gifts leaderboard is empty or when requested
        if (empty($topFansList) || $request->input('type') === 'likes') {
            $likeRecords = UserLike::where('user_id', $user->id)
                ->whereNotNull('sender_id')
                ->where('sender_id', '!=', $user->id)
                ->select('sender_id', DB::raw('SUM(likes_count) as total_likes'))
                ->groupBy('sender_id')
                ->orderBy('total_likes', 'desc')
                ->with('sender')
                ->take(50)
                ->get();

            if ($likeRecords->isNotEmpty()) {
                $topFansList = [];
                $rank = 1;
                foreach ($likeRecords as $rec) {
                    if (!$rec->sender) continue;
                    $crown = $rank === 1 ? 'gold' : ($rank === 2 ? 'silver' : ($rank === 3 ? 'bronze' : null));
                    $topFansList[] = [
                        'rank'            => $rank,
                        'user_id'         => $rec->sender->id,
                        'account_id'      => $rec->sender->account_id,
                        'display_name'    => $rec->sender->display_name,
                        'avatar_url'      => $rec->sender->avatar_url,
                        'gender'          => $rec->sender->gender,
                        'total_coins'     => (int) $rec->total_likes * 10,
                        'formatted_coins' => (int) $rec->total_likes . ' Likes',
                        'gifts_count'     => (int) $rec->total_likes,
                        'crown_type'      => $crown,
                        'badge'           => $rank <= 3 ? "Top #{$rank}" : "#{$rank}",
                    ];
                    $rank++;
                }
            }
        }

        // Fallback demo data if still empty
        if (empty($topFansList)) {
            $topFansList = [
                [
                    'rank'            => 1,
                    'user_id'         => 999,
                    'account_id'      => '1000293841',
                    'display_name'    => 'Raza me',
                    'avatar_url'      => asset('assets/images/defaults/avatar-male.png'),
                    'gender'          => 'male',
                    'total_coins'     => 54200,
                    'formatted_coins' => '54.20K',
                    'gifts_count'     => 14,
                    'crown_type'      => 'gold',
                    'badge'           => 'Top #1',
                ]
            ];
        }

        return response()->json([
            'status'  => true,
            'message' => 'Top fans leaderboard loaded successfully.',
            'data'    => [
                'host'     => [
                    'id'           => $user->id,
                    'account_id'   => $user->account_id,
                    'display_name' => $user->display_name,
                    'avatar_url'   => $user->avatar_url,
                ],
                'top_fans' => $topFansList,
            ],
        ]);
    }

    /**
     * 4. Send Like / Love Heart to Host during video call or profile.
     */
    public function sendLike(Request $request, ?string $id = null): JsonResponse
    {
        $sender = $this->resolveUser($request);
        if (!$sender) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        $receiverId = $id ?? $request->input('receiver_id') ?? $request->input('user_id');
        $receiver = User::where('id', $receiverId)->orWhere('account_id', $receiverId)->first();

        if (!$receiver) {
            return response()->json(['status' => false, 'message' => 'Host not found.'], 404);
        }

        $context = $request->input('context', 'call');

        $like = UserLike::firstOrNew([
            'user_id'   => $receiver->id,
            'sender_id' => $sender->id,
            'context'   => $context,
        ]);

        $like->likes_count = ($like->likes_count ?? 0) + (int) ($request->input('count', 1) ?: 1);
        $like->save();

        $totalLikes = (int) UserLike::where('user_id', $receiver->id)->sum('likes_count');
        $senderLikes = (int) UserLike::where('user_id', $receiver->id)->where('sender_id', $sender->id)->sum('likes_count');

        $topFan = [
            'id'           => $sender->id,
            'account_id'   => $sender->account_id,
            'name'         => $sender->display_name,
            'display_name' => $sender->display_name,
            'avatar_url'   => $sender->avatar_url,
            'formatted'    => $senderLikes . ' Likes',
            'likes_count'  => $senderLikes,
        ];

        return response()->json([
            'status'  => true,
            'message' => 'Love heart sent!',
            'data'    => [
                'receiver_id'     => $receiver->id,
                'total_likes'     => $totalLikes,
                'formatted_likes' => Gift::formatCoins($totalLikes),
                'sender_likes'    => $senderLikes,
                'top_fan'         => $topFan,
            ],
        ]);
    }

    /**
     * 5. Send Gift (Live Streaming Gift & Wallet Engine with Reverb Real-Time Broadcasting).
     * POST /api/gifts/send or POST /api/gift/send or POST /api/live/send-gift
     */
     public function sendGift(Request $request): JsonResponse
     {
         $validator = Validator::make($request->all(), [
             'stream_id'       => 'nullable',
             'receiver_id'     => 'required',
             'gift_id'         => 'required|exists:gifts,id',
             'quantity'        => 'nullable|integer|min:1|max:1000',
             'context'         => 'nullable|string|in:profile,live_call,chat,random_match,live_stream',
             'call_session_id' => 'nullable|integer',
         ]);
 
         if ($validator->fails()) {
             return response()->json([
                 'status'  => false,
                 'message' => 'Validation error.',
                 'errors'  => $validator->errors(),
             ], 422);
         }
 
         $sender = $this->resolveUser($request);
         if (!$sender) {
             return response()->json([
                 'status'  => false,
                 'message' => 'Unauthenticated. Please provide Bearer token or user_id.',
             ], 401);
         }
 
         $receiverId = $request->input('receiver_id');
         $receiver = User::where('id', $receiverId)->orWhere('account_id', $receiverId)->first();
 
         if (!$receiver) {
             return response()->json([
                 'status'  => false,
                 'message' => 'Receiver host not found.',
             ], 404);
         }
 
         if ($sender->id === $receiver->id) {
             return response()->json([
                 'status'  => false,
                 'message' => 'You cannot send a gift to yourself.',
             ], 400);
         }
 
         $gift = Gift::findOrFail($request->input('gift_id'));
         if (!$gift->is_active) {
             return response()->json([
                 'status'  => false,
                 'message' => 'This gift is currently unavailable.',
             ], 400);
         }
 
         $quantity = (int) ($request->input('quantity', 1) ?: 1);
         $coinPrice = (int) ($gift->coin_price ?: $gift->coins);
         $totalCost = $coinPrice * $quantity;
 
         return DB::transaction(function () use ($sender, $receiver, $gift, $quantity, $coinPrice, $totalCost, $request) {
             // 1. Lock Sender Wallet row to prevent race conditions & negative balance
             $senderWallet = Wallet::where('user_id', $sender->id)->lockForUpdate()->first();
             if (!$senderWallet) {
                 $senderWallet = $sender->getOrCreateWallet();
                 $senderWallet = Wallet::where('user_id', $sender->id)->lockForUpdate()->first();
             }
 
             // If wallet balance is lower than user coins, sync
             if ($senderWallet->balance < $sender->coins) {
                 $senderWallet->balance = (int) $sender->coins;
                 $senderWallet->save();
             }
 
             if (!$senderWallet || $senderWallet->balance < $totalCost) {
                return response()->json([
                    'status'              => false,
                    'can_send'            => false,
                    'code'                => 'INSUFFICIENT_BALANCE',
                    'show_recharge_modal' => true,
                    'message'             => "Insufficient coins! You need {$totalCost} coins but have " . ($senderWallet ? $senderWallet->balance : 0) . " coins.",
                    'required_coins'      => $totalCost,
                    'current_coins'       => $senderWallet ? $senderWallet->balance : 0,
                    'user_gems'           => $senderWallet ? $senderWallet->balance : 0,
                    'shortage'            => $totalCost - ($senderWallet ? $senderWallet->balance : 0),
                    'recharge_url'        => '/api/recharge/modal-data',
                ], 200);
            }
 
             // 2. Deduct coins from sender wallet & user balance
             $senderWallet->decrement('balance', $totalCost);
             $sender->decrement('coins', $totalCost);
             $senderBalanceAfter = (int) $senderWallet->fresh()->balance;
 
             // 3. Credit receiver/host earnings & profile received_coins
             $hostEarnings = $totalCost; // 100% earnings into Host Withdrawable Wallet
             $receiverWallet = Wallet::firstOrCreate(['user_id' => $receiver->id]);
             $receiverWallet->increment('earnings', $hostEarnings);
             $receiver->increment('coins', (int) floor($totalCost * 0.50)); // standard user balance share
             $receiver->increment('received_coins', $totalCost);

             $streamId = (string) ($request->input('stream_id') ?: ('stream_' . $receiver->id));

             // 4. Record Gift Transaction for live stream history
             $giftTx = GiftTransaction::create([
                 'stream_id'   => $streamId,
                 'sender_id'   => $sender->id,
                 'receiver_id' => $receiver->id,
                 'gift_id'     => $gift->id,
                 'coins_spent' => $totalCost,
             ]);

             // 4b. Host & Agency Commission Engine (safe, idempotent, active registered hosts only)
             try {
                 app(\App\Services\HostAgency\CommissionEngineService::class)->processEarningForReceiver(
                     (int) $receiver->id,
                     $totalCost,
                     'gift_transaction',
                     (int) $giftTx->id,
                     [
                         'sender_id' => $sender->id,
                         'gift_id'   => $gift->id,
                         'quantity'  => $quantity,
                         'context'   => $request->input('context', 'live_stream'),
                     ]
                 );
             } catch (\Throwable $e) {}

             // 5. Record UserGift collection ledger (visible on receiver's profile)
             $userGift = UserGift::create([
                 'user_id'         => $receiver->id,
                 'receiver_id'     => $receiver->id,
                 'sender_id'       => $sender->id,
                 'gift_id'         => $gift->id,
                 'quantity'        => $quantity,
                 'coins_per_unit'  => $coinPrice,
                 'total_coins'     => $totalCost,
                 'coin_amount'     => $totalCost,
                 'call_session_id' => $request->input('call_session_id'),
                 'context'         => $request->input('context', 'live_stream'),
             ]);

             // Update receiver charm level based on total received gifts
             try {
                 $totalCoinsReceived = (int) UserGift::where('user_id', $receiver->id)
                     ->orWhere('receiver_id', $receiver->id)
                     ->sum('total_coins');
                 $newCharm = \App\Models\CharmLevelSetting::calculateLevel($totalCoinsReceived);
                 if ($newCharm && isset($newCharm['level'])) {
                     $receiver->update(['charm_level' => $newCharm['level']]);
                 }
             } catch (\Throwable $e) {}
 
             // 6. Log Coin Transaction ledger
             CoinTransaction::create([
                 'user_id'       => $sender->id,
                 'type'          => 'gift_sent',
                 'amount'        => -$totalCost,
                 'balance_after' => $senderBalanceAfter,
                 'description'   => "Sent {$quantity}x {$gift->name} to {$receiver->display_name}",
                 'reference_id'  => $giftTx->id,
             ]);
 
             CoinTransaction::create([
                 'user_id'       => $receiver->id,
                 'type'          => 'gift_received',
                 'amount'        => $hostEarnings,
                 'balance_after' => (int) $receiverWallet->fresh()->earnings,
                 'description'   => "Received {$quantity}x {$gift->name} from {$sender->display_name} (+{$hostEarnings} earnings)",
                 'reference_id'  => $giftTx->id,
             ]);

             $senderLevelStr = $sender->level ?: 'Lv.1';
             $senderLevelNum = $sender->level_number ?: 1;

             // 7. Real-Time Broadcast Payload for Flutter / Web Clients
             $eventData = [
                 'stream_id'           => $streamId,
                 'sender_id'           => $sender->id,
                 'sender_name'         => $sender->display_name ?? $sender->name,
                 'sender_avatar'       => $sender->avatar_url,
                 'sender_level'        => $senderLevelStr,
                 'sender_level_number' => $senderLevelNum,
                 'level'               => $senderLevelStr,
                 'level_number'        => $senderLevelNum,
                 'current_level'       => $senderLevelNum,
                 'gift_id'             => $gift->id,
                 'gift_name'           => $gift->name,
                 'icon_url'            => $gift->icon_url ?: $gift->image_url,
                 'image_url'           => $gift->image_url ?: $gift->icon_url,
                 'animation_url'       => $gift->animation_url ?: ($gift->file_url ?: $gift->animation_full_url),
                 'animation_asset_url' => $gift->animation_url ?: ($gift->file_url ?: $gift->animation_full_url),
                 'file_url'            => $gift->file_url ?: ($gift->animation_url ?: $gift->animation_full_url),
                 'format'              => $gift->format ?? ($gift->animation_type ?: 'svga'),
                 'animation_type'      => $gift->animation_type ?? ($gift->format ?: 'svga'),
                 'display_type'        => $gift->display_type ?? ($gift->is_broadcast ? 'fullscreen' : 'bubble'),
                 'quantity'            => $quantity,
                 'coins_spent'         => $totalCost,
                 'sender_coins_left'   => $senderBalanceAfter,
             ];

             // 8. Trigger Laravel Reverb Real-Time Broadcast Event (GiftReceivedEvent, LiveGiftSentEvent, GiftSent)
             try {
                 broadcast(new \App\Events\GiftReceivedEvent($receiver->id, $eventData))->toOthers();
             } catch (\Throwable $e) {
                 \Illuminate\Support\Facades\Log::warning("GiftReceivedEvent broadcast error: " . $e->getMessage());
             }

             try {
                 broadcast(new LiveGiftSentEvent($streamId, $eventData))->toOthers();
             } catch (\Throwable $e) {
                 \Illuminate\Support\Facades\Log::warning("Reverb broadcast error: " . $e->getMessage());
             }

             try {
                 $callSessionChannel = $request->input('call_session_id') ?: $streamId;
                 broadcast(new \App\Events\GiftSent($callSessionChannel, $eventData))->toOthers();
             } catch (\Throwable $e) {
                 \Illuminate\Support\Facades\Log::warning("GiftSent broadcast error: " . $e->getMessage());
             }
 
             // 9. Send In-App & FCM Push Notification (Non-blocking queue)
             Notification::createNotification(
                 userId: $receiver->id,
                 actorId: $sender->id,
                 type: 'gift',
                 title: "New Gift Received! 🎁",
                 message: "{$sender->display_name} sent you {$quantity}x {$gift->name} (+{$totalCost} coins)!",
                 data: [
                     'gift_id'      => $gift->id,
                     'gift_name'    => $gift->name,
                     'gift_icon'    => $gift->image_url,
                     'quantity'     => $quantity,
                     'coins_earned' => $hostEarnings,
                     'sender_id'    => $sender->id,
                     'sender_name'  => $sender->display_name,
                 ]
             );
 
             try {
                 PushNotificationService::queueGiftPush($sender, $receiver, $gift, $hostEarnings);
             } catch (\Throwable $e) {}
 
             return response()->json([
                 'status'            => true,
                 'message'           => 'Gift sent successfully!',
                 'remaining_balance' => $senderBalanceAfter,
                 'gift'              => $eventData,
                 'data'              => [
                     'transaction_id'    => $giftTx->id,
                     'remaining_balance' => $senderBalanceAfter,
                     'gift'              => $eventData,
                 ],
             ]);
         });
     }
}

