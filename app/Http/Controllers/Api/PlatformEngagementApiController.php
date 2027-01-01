<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FakeLiveStream;
use App\Models\FlaggedContent;
use App\Models\Reaction;
use App\Models\SocialPost;
use App\Models\SocialPostComment;
use App\Models\SocialPostLike;
use App\Models\StoreItem;
use App\Models\SuggestedMessage;
use App\Models\User;
use App\Models\UserStoreItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class PlatformEngagementApiController extends Controller
{
    protected function resolveUser(Request $request): ?User
    {
        if (Auth::guard('sanctum')->check()) {
            return Auth::guard('sanctum')->user();
        }
        $uid = $request->header('X-User-Id') ?? $request->input('user_id');
        if ($uid) {
            return User::find($uid) ?? User::where('account_id', $uid)->first();
        }
        return null;
    }

    /* ==================== STORE (RIDE, THEME, FRAME) ==================== */

    public function storeItems(Request $request, ?string $type = null): JsonResponse
    {
        $t = $type ?: $request->input('type');
        $query = StoreItem::where('is_active', true)->orderBy('sort_order')->latest();
        if (in_array($t, ['ride', 'theme', 'frame'], true)) {
            $query->where('type', $t);
        }

        return response()->json([
            'status' => true,
            'data'   => $query->get(),
        ]);
    }

    public function purchaseStoreItem(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }

        $request->validate(['store_item_id' => 'required|exists:store_items,id']);
        $item = StoreItem::where('is_active', true)->findOrFail($request->store_item_id);

        if ((int) $user->coins < (int) $item->coin_price) {
            return response()->json([
                'status' => false,
                'code'   => 'INSUFFICIENT_BALANCE',
                'message' => 'Insufficient coins to purchase this item.',
            ], 402);
        }

        DB::beginTransaction();
        try {
            $user->decrement('coins', $item->coin_price);

            // Unequip other items of same type
            UserStoreItem::where('user_id', $user->id)
                ->where('type', $item->type)
                ->update(['is_equipped' => false]);

            $owned = UserStoreItem::create([
                'user_id'         => $user->id,
                'store_item_id'   => $item->id,
                'type'            => $item->type,
                'purchased_price' => $item->coin_price,
                'expires_at'      => now()->addDays($item->validity_days),
                'is_equipped'     => true,
            ]);

            if ($item->type === 'frame' && $item->full_asset_url) {
                $user->update(['avatar_frame' => $item->asset_url]);
            }

            DB::commit();
            return response()->json([
                'status'     => true,
                'message'    => "{$item->name} purchased and equipped for {$item->validity_days} days!",
                'new_coins'  => (int) $user->fresh()->coins,
                'data'       => $owned->load('storeItem'),
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function myStoreItems(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }

        $items = UserStoreItem::with('storeItem')
            ->where('user_id', $user->id)
            ->where(fn($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->latest()
            ->get();

        return response()->json(['status' => true, 'data' => $items]);
    }

    /**
     * POST /api/store/equip
     * Activates/deactivates a user's own purchased theme/frame/ride (affects ONLY this user, live via AJAX).
     */
    public function equipStoreItem(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }

        $request->validate([
            'store_item_id' => 'required|integer',
            'equip'         => 'nullable|boolean',
        ]);

        $owned = UserStoreItem::with('storeItem')
            ->where('user_id', $user->id)
            ->where(function ($q) use ($request) {
                $q->where('store_item_id', $request->store_item_id)
                  ->orWhere('id', $request->store_item_id);
            })
            ->where(fn($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->first();

        if (!$owned) {
            return response()->json(['status' => false, 'message' => 'You do not own an active copy of this item.'], 404);
        }

        $equip = $request->has('equip') ? $request->boolean('equip') : !$owned->is_equipped;

        // Unequip all other items of the same type for THIS user only
        UserStoreItem::where('user_id', $user->id)
            ->where('type', $owned->type)
            ->update(['is_equipped' => false]);

        $owned->is_equipped = $equip;
        $owned->save();

        if ($owned->type === 'frame') {
            $user->update(['avatar_frame' => $equip ? $owned->storeItem?->asset_url : null]);
        }

        \App\Services\LiveSyncService::bump(['themes', 'store', 'hosts']);

        return response()->json([
            'status'      => true,
            'is_equipped' => $equip,
            'message'     => $equip
                ? ($owned->storeItem?->name ?? 'Item') . ' activated on your profile/stream!'
                : ($owned->storeItem?->name ?? 'Item') . ' deactivated.',
            'data'        => $owned->fresh()->load('storeItem'),
        ]);
    }

    /**
     * GET /api/store/active-theme
     * Returns both the Admin Global App Theme (if any) and the authenticated user's equipped personal theme.
     */
    public function activeTheme(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);

        $globalTheme = StoreItem::where('type', 'theme')
            ->where('is_active', true)
            ->where('is_global_app_theme', true)
            ->first();

        $userTheme = null;
        if ($user) {
            $owned = UserStoreItem::with('storeItem')
                ->where('user_id', $user->id)
                ->where('type', 'theme')
                ->where('is_equipped', true)
                ->where(fn($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->latest()
                ->first();
            if ($owned && $owned->storeItem && $owned->storeItem->is_active) {
                $userTheme = $owned->storeItem;
            }
        }

        return response()->json([
            'status'            => true,
            'global_app_theme'  => $globalTheme,
            'user_active_theme' => $userTheme,
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    /* ==================== REACTIONS & SUGGESTED MESSAGES ==================== */

    public function reactions(): JsonResponse
    {
        $reactions = Reaction::where('is_active', true)->orderBy('sort_order')->latest()->get();
        return response()->json(['status' => true, 'data' => $reactions]);
    }

    public function suggestedMessages(): JsonResponse
    {
        $messages = SuggestedMessage::where('is_active', true)->orderBy('sort_order')->latest()->get();
        return response()->json(['status' => true, 'data' => $messages]);
    }

    /* ==================== SOCIAL MEDIA: POSTS & SHORTS ==================== */

    public function socialFeed(Request $request, string $type = 'post'): JsonResponse
    {
        $user = $this->resolveUser($request);
        $perPage = min(50, max(5, (int) $request->input('per_page', 20)));
        $requestOrigin = rtrim($request->getSchemeAndHttpHost(), '/');

        $query = SocialPost::with(['user'])
            ->where('type', $type === 'short' ? 'short' : 'post')
            ->where('is_active', true);

        if ($request->filled('user_id')) {
            $query->where('user_id', (int) $request->input('user_id'));
        }

        $posts = $query->latest()->paginate($perPage);

        $postIds = $posts->pluck('id');
        $myReactions = $user
            ? SocialPostLike::where('user_id', $user->id)
                ->whereIn('social_post_id', $postIds)
                ->pluck('reaction_type', 'social_post_id')
                ->toArray()
            : [];

        $reactionTotalsRaw = SocialPostLike::whereIn('social_post_id', $postIds)
            ->selectRaw('social_post_id, reaction_type, COUNT(*) as cnt')
            ->groupBy('social_post_id', 'reaction_type')
            ->get();

        $reactionCountsByPost = [];
        foreach ($reactionTotalsRaw as $row) {
            $reactionCountsByPost[$row->social_post_id][$row->reaction_type ?: 'like'] = (int) $row->cnt;
        }

        $resolveMediaUrl = function (?string $raw) use ($requestOrigin): ?string {
            if (!$raw) return null;
            $raw = str_replace('\\', '/', trim($raw));
            if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://')) {
                // If file exists locally in public/, serve from current request origin (works on both localhost & chinchins.live)
                $path = parse_url($raw, PHP_URL_PATH) ?: '';
                if ($path && file_exists(public_path(ltrim($path, '/')))) {
                    return $requestOrigin . '/' . ltrim($path, '/');
                }
                return $raw;
            }
            return $requestOrigin . '/' . ltrim($raw, '/');
        };

        $items = collect($posts->items())->map(function ($p) use ($myReactions, $reactionCountsByPost, $user, $resolveMediaUrl) {
            $u = $p->user;
            $myReaction = $myReactions[$p->id] ?? null;
            return [
                'id'               => $p->id,
                'code'             => $p->code,
                'type'             => $p->type,
                'caption'          => $p->caption,
                'media_url'        => $resolveMediaUrl($p->media_url ?: $p->full_media_url),
                'thumbnail_url'    => $resolveMediaUrl($p->thumbnail_url ?: $p->full_thumbnail_url),
                'duration_seconds' => $p->duration_seconds,
                'privacy'          => $p->privacy,
                'likes_count'      => (int) $p->likes_count,
                'comments_count'   => (int) $p->comments_count,
                'shares_count'     => (int) ($p->shares_count ?? 0),
                'views_count'      => (int) $p->views_count,
                'is_liked'         => $myReaction !== null,
                'my_reaction'      => $myReaction,
                'reaction_counts'  => $reactionCountsByPost[$p->id] ?? (object) [],
                'is_owner'         => $user && (int) $user->id === (int) $p->user_id,
                'created_at'       => $p->created_at?->toIso8601String(),
                'user'             => [
                    'id'           => $u?->id,
                    'name'         => $u?->display_name ?? $u?->name ?? 'User',
                    'display_name' => $u?->display_name ?? $u?->name ?? 'User',
                    'account_id'   => $u?->account_id,
                    'country'      => $u?->country ?: 'Bangladesh',
                    'country_flag' => $u?->country_flag ?: '🇧🇩',
                    'avatar_url'   => $resolveMediaUrl($u?->avatar_url),
                ],
            ];
        });

        return response()->json([
            'status' => true,
            'data'   => $items,
            'meta'   => [
                'current_page' => $posts->currentPage(),
                'last_page'    => $posts->lastPage(),
                'total'        => $posts->total(),
            ],
        ]);
    }

    public function createSocialPost(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }

        $request->validate([
            'type'             => 'required|in:post,short',
            'caption'          => 'nullable|string|max:1000',
            'media_file'       => 'required|file|max:102400',
            'thumbnail_file'   => 'nullable|image|max:10240',
            'duration_seconds' => 'nullable|integer|min:0|max:300',
            'privacy'          => 'nullable|in:everyone,fans,private',
        ]);

        $type = $request->input('type', 'post');
        $dir = public_path("uploads/social/{$type}s");
        if (!File::exists($dir)) File::makeDirectory($dir, 0777, true, true);

        $file = $request->file('media_file');
        $fileName = "{$type}_" . time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
        $file->move($dir, $fileName);
        $mediaUrl = "uploads/social/{$type}s/{$fileName}";

        $thumbUrl = $type === 'post' ? $mediaUrl : null;
        if ($request->hasFile('thumbnail_file')) {
            $tFile = $request->file('thumbnail_file');
            $tName = "thumb_{$type}_" . time() . '_' . Str::random(6) . '.' . $tFile->getClientOriginalExtension();
            $tFile->move($dir, $tName);
            $thumbUrl = "uploads/social/{$type}s/{$tName}";
        }

        $prefix = $type === 'short' ? 'SH' : 'PO';
        $post = SocialPost::create([
            'code'             => $prefix . random_int(10000000, 99999999),
            'user_id'          => $user->id,
            'type'             => $type,
            'caption'          => $request->input('caption'),
            'media_url'        => $mediaUrl,
            'thumbnail_url'    => $thumbUrl,
            'duration_seconds' => (int) $request->input('duration_seconds', 0),
            'privacy'          => $request->input('privacy', 'everyone'),
            'post_source'      => ($user->is_fake ?? false) ? 'fake' : 'real',
            'is_active'        => true,
        ]);

        return response()->json([
            'status'  => true,
            'message' => ucfirst($type) . ' published successfully!',
            'data'    => $post,
        ], 201);
    }

    public function updateSocialPost(Request $request, $id): JsonResponse
    {
        $user = $this->resolveUser($request);
        $post = SocialPost::findOrFail($id);
        if (!$user || (int) $post->user_id !== (int) $user->id) {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 403);
        }

        $post->update([
            'caption' => $request->input('caption', $post->caption),
            'privacy' => $request->input('privacy', $post->privacy),
        ]);

        return response()->json(['status' => true, 'message' => 'Updated successfully', 'data' => $post]);
    }

    public function deleteSocialPost(Request $request, $id): JsonResponse
    {
        $user = $this->resolveUser($request);
        $post = SocialPost::findOrFail($id);
        if (!$user || (int) $post->user_id !== (int) $user->id) {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 403);
        }

        SocialPostComment::where('social_post_id', $post->id)->delete();
        $post->delete();

        return response()->json(['status' => true, 'message' => 'Deleted successfully']);
    }

    public function toggleLike(Request $request, $id): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }

        $allowedReactions = ['like', 'love', 'care', 'haha', 'wow', 'sad', 'angry'];
        $reaction = strtolower((string) $request->input('reaction_type', 'like'));
        if (!in_array($reaction, $allowedReactions, true)) {
            $reaction = 'like';
        }

        $post = SocialPost::findOrFail($id);
        $existing = SocialPostLike::where('social_post_id', $post->id)->where('user_id', $user->id)->first();
        if ($existing) {
            if (($existing->reaction_type ?: 'like') === $reaction && !$request->boolean('force_set')) {
                $existing->delete();
                $post->decrement('likes_count');
                $liked = false;
                $myReaction = null;
            } else {
                $existing->update(['reaction_type' => $reaction]);
                $liked = true;
                $myReaction = $reaction;
            }
        } else {
            SocialPostLike::create([
                'social_post_id' => $post->id,
                'user_id'        => $user->id,
                'reaction_type'  => $reaction,
            ]);
            $post->increment('likes_count');
            $liked = true;
            $myReaction = $reaction;
        }

        $counts = SocialPostLike::where('social_post_id', $post->id)
            ->selectRaw('reaction_type, COUNT(*) as cnt')
            ->groupBy('reaction_type')
            ->pluck('cnt', 'reaction_type')
            ->toArray();

        return response()->json([
            'status'          => true,
            'is_liked'        => $liked,
            'liked'           => $liked,
            'my_reaction'     => $myReaction,
            'likes_count'     => max(0, (int) $post->fresh()->likes_count),
            'reaction_counts' => $counts,
        ]);
    }

    public function shareSocialPost(Request $request, $id): JsonResponse
    {
        $post = SocialPost::findOrFail($id);
        $post->increment('shares_count');

        return response()->json([
            'status'       => true,
            'shares_count' => (int) $post->fresh()->shares_count,
        ]);
    }

    public function comments($id): JsonResponse
    {
        $comments = SocialPostComment::with('user:id,name,display_name,account_id,avatar')
            ->where('social_post_id', $id)
            ->where('is_active', true)
            ->latest()
            ->limit(100)
            ->get()
            ->map(fn($c) => [
                'id'         => $c->id,
                'comment'    => $c->comment,
                'created_at' => $c->created_at?->toIso8601String(),
                'user'       => [
                    'id'         => $c->user?->id,
                    'name'       => $c->user?->display_name ?? $c->user?->name ?? 'User',
                    'avatar_url' => $c->user?->avatar_url,
                ],
            ]);

        return response()->json(['status' => true, 'data' => $comments]);
    }

    public function addComment(Request $request, $id): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }

        $request->validate(['comment' => 'required|string|max:500']);
        $post = SocialPost::findOrFail($id);

        $comment = SocialPostComment::create([
            'social_post_id' => $post->id,
            'user_id'        => $user->id,
            'comment'        => trim($request->comment),
            'is_active'      => true,
        ]);
        $post->increment('comments_count');

        return response()->json([
            'status'  => true,
            'message' => 'Comment added',
            'data'    => [
                'id'         => $comment->id,
                'comment'    => $comment->comment,
                'created_at' => $comment->created_at?->toIso8601String(),
                'user'       => [
                    'id'         => $user->id,
                    'name'       => $user->display_name ?? $user->name,
                    'avatar_url' => $user->avatar_url,
                ],
            ],
        ], 201);
    }

    /* ==================== FAKE LIVE STREAMS ==================== */

    public function fakeLiveStreams(Request $request): JsonResponse
    {
        $streamType = $request->input('stream_type');
        $query = FakeLiveStream::with('user:id,name,display_name,account_id,avatar,country,gender,is_locked')
            ->where('is_streaming', true)
            ->whereHas('user', fn($q) => $q->where('is_locked', false));

        if (in_array($streamType, ['video', 'audio'], true)) {
            $query->where('stream_type', $streamType);
        }

        $streams = $query->latest()->get()->map(fn($s) => [
            'id'            => $s->id,
            'is_fake'       => true,
            'title'         => $s->title ?: 'Live Stream',
            'stream_type'   => $s->stream_type,
            'room_name'     => $s->room_name ?: ('fake_live_' . $s->id),
            'thumbnail_url' => $s->full_thumbnail_url ?: $s->user?->avatar_url,
            'stream_url'    => $s->full_stream_url,
            'viewer_count'  => $s->viewer_count,
            'host'          => [
                'id'         => $s->user?->id,
                'name'       => $s->user?->display_name ?? $s->user?->name ?? 'Host',
                'account_id' => $s->user?->account_id,
                'avatar_url' => $s->user?->avatar_url,
                'country'    => $s->user?->country ?: 'Bangladesh',
            ],
        ]);

        return response()->json(['status' => true, 'data' => $streams]);
    }

    /* ==================== FLAG CONTENT API ==================== */

    public function reportFlaggedContent(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        $request->validate([
            'content_type' => 'required|in:user,post,short,comment',
            'content_id'   => 'nullable|integer',
            'target_user_id' => 'nullable|integer',
            'reason'       => 'nullable|string|max:500',
        ]);

        $flag = FlaggedContent::create([
            'flag_code'            => 'FLG' . random_int(100000, 999999),
            'user_id'              => $request->input('target_user_id'),
            'reporter_id'          => $user?->id,
            'content_type'         => $request->content_type,
            'content_id'           => $request->input('content_id'),
            'content_preview'      => $request->input('content_preview'),
            'ai_detection_details' => $request->input('reason', 'User reported / Flagged content'),
            'status'               => 'pending',
        ]);

        if (in_array($request->content_type, ['post', 'short'], true) && $request->filled('content_id')) {
            SocialPost::where('id', $request->content_id)->increment('reports_count');
        }

        return response()->json([
            'status'  => true,
            'message' => 'Content flagged for moderation review.',
            'data'    => $flag,
        ], 201);
    }

    /* ==================== HOST DOCUMENTS, HOST LEVELS, LIVE HISTORY, COIN HISTORY, COIN PLANS ==================== */

    public function hostDocuments(): JsonResponse
    {
        $docs = \App\Models\HostDocument::where('is_active', true)->orderBy('sort_order')->get();
        return response()->json(['status' => true, 'data' => $docs]);
    }

    public function hostLevels(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        $levels = \App\Models\HostLevel::where('is_active', true)->orderBy('level_number')->get();
        $earnedCoins = (int) ($user?->received_coins ?? 0);
        $currentLevel = $levels->where('required_coins', '<=', $earnedCoins)->last() ?? $levels->first();

        return response()->json([
            'status'        => true,
            'earned_coins'  => $earnedCoins,
            'current_level' => $currentLevel,
            'data'          => $levels,
        ]);
    }

    public function liveStreamHistory(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        $type = $request->input('type', 'all');
        $query = \App\Models\LiveStream::with('host:id,name,display_name,account_id,avatar');
        if ($request->boolean('mine') && $user) {
            $query->where('host_id', $user->id);
        }
        if (in_array($type, ['video', 'audio', 'multi'], true)) {
            $query->where('stream_type', $type);
        }

        $sessions = $query->latest()->limit(50)->get()->map(fn($s) => [
            'id'           => $s->id,
            'session'      => $s->channel_name ?: ('Live_' . $s->id),
            'title'        => $s->title ?: 'Live Session',
            'stream_type'  => $s->stream_type ?: 'video',
            'viewer_count' => (int) ($s->viewer_count ?? 0),
            'coins'        => (int) ($s->total_gifts_coins ?? 0),
            'status'       => $s->status ?? 'ended',
            'started_at'   => $s->started_at?->toIso8601String() ?? $s->created_at?->toIso8601String(),
            'ended_at'     => $s->ended_at?->toIso8601String(),
            'host'         => [
                'id'         => $s->host?->id,
                'name'       => $s->host?->display_name ?? $s->host?->name ?? 'Host',
                'avatar_url' => $s->host?->avatar_url,
            ],
        ]);

        return response()->json(['status' => true, 'data' => $sessions]);
    }

    public function coinHistory(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }

        $tab = $request->input('tab', 'plan_buy');
        $items = [];

        if ($tab === 'plan_buy') {
            $items = \App\Models\DepositRequest::with(['coinPackage', 'paymentMethod'])
                ->where('user_id', $user->id)
                ->latest()->limit(50)->get()
                ->map(fn($r) => [
                    'id'      => $r->transaction_id ?: ('TXN' . $r->id),
                    'title'   => $r->coinPackage?->title ?? 'Coin Plan',
                    'gateway' => $r->paymentMethod?->name ?? 'Wallet',
                    'coins'   => (int) ($r->coins ?? 0),
                    'amount'  => (float) ($r->amount ?? 0),
                    'status'  => $r->status,
                    'date'    => $r->created_at?->toIso8601String(),
                ]);
        } elseif ($tab === 'admin_add' || $tab === 'admin_deduct') {
            $q = \App\Models\CoinTransaction::where('user_id', $user->id);
            $tab === 'admin_add' ? $q->where('amount', '>', 0) : $q->where('amount', '<', 0);
            $items = $q->latest()->limit(50)->get()->map(fn($r) => [
                'id'      => 'CTX' . $r->id,
                'title'   => $r->description ?: ($tab === 'admin_add' ? 'Coin Added' : 'Coin Deducted'),
                'gateway' => $r->type ?? 'Admin',
                'coins'   => (int) $r->amount,
                'amount'  => 0,
                'status'  => 'completed',
                'date'    => $r->created_at?->toIso8601String(),
            ]);
        } else {
            $q = \App\Models\UserGift::with('gift');
            $tab === 'spend_gift' ? $q->where('sender_id', $user->id) : $q->where('user_id', $user->id);
            $items = $q->latest()->limit(50)->get()->map(fn($r) => [
                'id'      => 'GFT' . $r->id,
                'title'   => ($r->gift?->name ?? 'Gift') . ' x' . ($r->quantity ?? 1),
                'gateway' => 'Gift',
                'coins'   => $tab === 'earned_gift' ? (int) $r->total_coins : -((int) $r->total_coins),
                'amount'  => 0,
                'status'  => 'completed',
                'date'    => $r->created_at?->toIso8601String(),
            ]);
        }

        return response()->json(['status' => true, 'tab' => $tab, 'data' => $items]);
    }

    public function coinPlans(): JsonResponse
    {
        $plans = \App\Models\CoinPackage::where('is_active', true)->orderBy('coins')->get();
        return response()->json(['status' => true, 'data' => $plans]);
    }

    /* ==================== APP LANGUAGES, REPORT REASONS, CONTENT REPORTS & HELP CENTER ==================== */

    public function appLanguages(): JsonResponse
    {
        $langs = \App\Models\AppLanguage::where('is_active', true)->orderByDesc('is_default')->orderBy('sort_order')->get();
        return response()->json(['status' => true, 'data' => $langs]);
    }

    public function reportReasons(): JsonResponse
    {
        $reasons = \App\Models\ReportReason::where('is_active', true)->orderBy('sort_order')->get();
        return response()->json(['status' => true, 'data' => $reasons]);
    }

    public function submitReport(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }

        $request->validate([
            'report_type'      => 'required|in:short,post,user,comment',
            'reason_text'      => 'required|string|max:255',
            'reason_id'        => 'nullable|integer',
            'reported_user_id' => 'nullable|integer',
            'target_id'        => 'nullable|integer',
            'target_preview'   => 'nullable|string|max:500',
        ]);

        $report = \App\Models\ContentReport::create([
            'reporter_id'      => $user->id,
            'reported_user_id' => $request->input('reported_user_id'),
            'report_type'      => $request->report_type,
            'target_id'        => $request->input('target_id'),
            'target_preview'   => $request->input('target_preview'),
            'reason_id'        => $request->input('reason_id'),
            'reason_text'      => trim($request->reason_text),
            'status'           => 'pending',
        ]);

        if (in_array($request->report_type, ['short', 'post'], true) && $request->filled('target_id')) {
            SocialPost::where('id', $request->target_id)->increment('reports_count');
        }

        return response()->json([
            'status'  => true,
            'message' => 'Report submitted to admin moderation.',
            'data'    => $report,
        ], 201);
    }

    public function submitHelpTicket(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }

        $request->validate([
            'title'       => 'required|string|max:200',
            'description' => 'required|string|max:2000',
            'contact'     => 'nullable|string|max:150',
            'attachment'  => 'nullable|image|max:10240',
        ]);

        $attPath = null;
        if ($request->hasFile('attachment')) {
            $dir = public_path('uploads/help');
            if (!File::exists($dir)) File::makeDirectory($dir, 0777, true, true);
            $f = $request->file('attachment');
            $name = 'help_' . time() . '_' . Str::random(6) . '.' . $f->getClientOriginalExtension();
            $f->move($dir, $name);
            $attPath = 'uploads/help/' . $name;
        }

        $ticket = \App\Models\HelpTicket::create([
            'user_id'        => $user->id,
            'title'          => trim($request->title),
            'description'    => trim($request->description),
            'contact'        => trim((string) ($request->input('contact') ?: $user->email)),
            'attachment_url' => $attPath,
            'status'         => 'pending',
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Help ticket submitted! Our support team will review it shortly.',
            'data'    => $ticket,
        ], 201);
    }

    public function myHelpTickets(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }

        $tickets = \App\Models\HelpTicket::where('user_id', $user->id)->latest()->limit(50)->get();
        return response()->json(['status' => true, 'data' => $tickets]);
    }

    /* ==================== AGENCIES LIST & HOST APPLICATION (WITH ID + VIDEO PROOF) ==================== */

    public function activeAgencies(): JsonResponse
    {
        $agencies = \App\Models\Agency::where('status', 'active')
            ->select('id', 'name', 'code', 'country', 'commission_rate')
            ->orderBy('name')
            ->get();

        return response()->json(['status' => true, 'data' => $agencies]);
    }

    public function activeCurrencies(): JsonResponse
    {
        $currencies = \App\Models\Currency::where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $default = $currencies->firstWhere('is_default', true) ?? $currencies->first();

        return response()->json([
            'status'  => true,
            'default' => $default,
            'data'    => $currencies,
        ]);
    }

    public function submitHostApplication(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }

        $request->validate([
            'agency_id'        => 'nullable|integer|exists:agencies,id',
            'full_name'        => 'required|string|max:150',
            'country'          => 'nullable|string|max:80',
            'phone'            => 'nullable|string|max:40',
            'document_type'    => 'nullable|string|max:80',
            'application_note' => 'nullable|string|max:500',
            'id_proof_file'    => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:10240',
            'video_proof_file' => 'nullable|file|mimes:mp4,mov,webm|max:30720',
        ]);

        $idProofPath = null;
        if ($request->hasFile('id_proof_file')) {
            $dir = public_path('uploads/host_docs');
            if (!File::exists($dir)) File::makeDirectory($dir, 0777, true, true);
            $f = $request->file('id_proof_file');
            $name = 'id_' . $user->id . '_' . time() . '.' . $f->getClientOriginalExtension();
            $f->move($dir, $name);
            $idProofPath = 'uploads/host_docs/' . $name;

            \App\Models\KycVerification::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'document_type'   => $request->input('document_type', 'National ID'),
                    'front_image_url' => asset($idProofPath),
                    'status'          => 'pending',
                ]
            );
        }

        if ($request->hasFile('video_proof_file')) {
            $dir = public_path('uploads/host_videos');
            if (!File::exists($dir)) File::makeDirectory($dir, 0777, true, true);
            $f = $request->file('video_proof_file');
            $name = 'vid_' . $user->id . '_' . time() . '.' . $f->getClientOriginalExtension();
            $f->move($dir, $name);
            if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'profile_video_url')) {
                $user->update(['profile_video_url' => asset('uploads/host_videos/' . $name)]);
            }
        }

        $agencyId = $request->input('agency_id');
        $app = \App\Models\HostApplication::create([
            'user_id'              => $user->id,
            'host_type'            => $agencyId ? 'agency' : 'independent',
            'agency_id'            => $agencyId,
            'submitted_by_user_id' => $user->id,
            'recruitment_source'   => 'app',
            'full_name'            => trim($request->full_name),
            'email'                => $user->email,
            'phone'                => $request->input('phone', $user->phone),
            'country'              => $request->input('country', $user->country),
            'application_note'     => $request->input('application_note'),
            'status'               => 'pending',
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Host application submitted successfully! Waiting for agency/admin approval.',
            'data'    => $app,
        ], 201);
    }
}
