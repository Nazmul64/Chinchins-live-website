<?php

namespace App\Http\Controllers\Api;

use App\Events\UserAvailabilityUpdated;
use App\Http\Controllers\Controller;
use App\Models\BlockedUser;
use App\Models\CallSetting;
use App\Models\LiveStream;
use App\Models\RandomDiscoveryLog;
use App\Models\User;
use App\Models\UserAvailability;
use App\Models\UserFollow;
use App\Models\VideoCallRequest;
use App\Models\VideoCallSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RandomDiscoveryController extends Controller
{
    /**
     * Heartbeat freshness threshold in minutes. Users older than this are auto-marked offline.
     */
    private const HEARTBEAT_TTL_MINUTES = 5;

    /**
     * Resolve strictly authenticated user via Sanctum Bearer token.
     */
    protected function authenticate(Request $request): ?User
    {
        if ($user = $request->user('sanctum')) {
            return $user;
        }
        if (Auth::guard('sanctum')->check()) {
            return Auth::guard('sanctum')->user();
        }
        $token = $request->bearerToken();
        if ($token && class_exists(\Laravel\Sanctum\PersonalAccessToken::class)) {
            $pat = \Laravel\Sanctum\PersonalAccessToken::findToken(trim($token));
            if ($pat && $pat->tokenable instanceof User) {
                return $pat->tokenable;
            }
        }
        return null;
    }

    /**
     * Automatically mark stale user_availabilities offline when heartbeat expires.
     */
    protected function expireStaleAvailabilities(): void
    {
        if (!Schema::hasTable('user_availabilities')) {
            return;
        }

        $cutoff = now()->subMinutes(self::HEARTBEAT_TTL_MINUTES);
        $staleUserIds = UserAvailability::where('is_online', true)
            ->where('availability', '!=', UserAvailability::STATUS_BUSY)
            ->whereNotNull('last_seen')
            ->where('last_seen', '<', $cutoff)
            ->pluck('user_id');

        if ($staleUserIds->isEmpty()) {
            return;
        }

        UserAvailability::whereIn('user_id', $staleUserIds)->update([
            'is_online'    => false,
            'availability' => UserAvailability::STATUS_OFFLINE,
            'updated_at'   => now(),
        ]);

        User::whereIn('id', $staleUserIds)->update([
            'is_online'     => false,
            'online_status' => 'offline',
        ]);
    }

    /**
     * GET /api/random-users
     * Returns paginated eligible online & available users in non-repeating random order.
     */
    public function index(Request $request): JsonResponse
    {
        $viewer = $this->authenticate($request);
        if (!$viewer) {
            return response()->json([
                'status'  => false,
                'message' => 'Authentication required.',
            ], 401);
        }

        $config = CallSetting::getAllConfig();
        if (!($config['random_discovery_enabled'] ?? true)) {
            return response()->json([
                'status'  => false,
                'message' => 'Random User Discovery is currently disabled by administrator.',
                'data'    => ['users' => [], 'config' => $this->publicDiscoveryConfig($config)],
            ], 403);
        }

        // Keep viewer's own heartbeat fresh (without overriding DND/busy)
        $this->touchViewerHeartbeat($viewer);
        $this->expireStaleAvailabilities();

        return $this->buildDiscoveryResponse($request, $viewer, $config, false);
    }

    /**
     * GET /api/random-users/refresh
     * Generates a fresh random seed and rotates discovery ordering for pull-to-refresh.
     */
    public function refresh(Request $request): JsonResponse
    {
        $viewer = $this->authenticate($request);
        if (!$viewer) {
            return response()->json([
                'status'  => false,
                'message' => 'Authentication required.',
            ], 401);
        }

        $config = CallSetting::getAllConfig();
        if (!($config['random_discovery_enabled'] ?? true)) {
            return response()->json([
                'status'  => false,
                'message' => 'Random User Discovery is currently disabled by administrator.',
                'data'    => ['users' => [], 'config' => $this->publicDiscoveryConfig($config)],
            ], 403);
        }

        $this->touchViewerHeartbeat($viewer);
        $this->expireStaleAvailabilities();

        return $this->buildDiscoveryResponse($request, $viewer, $config, true);
    }

    /**
     * Core eligible random user query builder with anti-repetition & pagination.
     */
    protected function buildDiscoveryResponse(Request $request, User $viewer, array $config, bool $forceRefresh): JsonResponse
    {
        $defaultPerPage = max(5, min(50, (int) ($config['available_users_per_page'] ?? 20)));
        $perPage = max(5, min(50, (int) $request->query('per_page', $defaultPerPage)));
        $page = $forceRefresh ? 1 : max(1, (int) $request->query('page', 1));

        $seed = $forceRefresh
            ? random_int(100000, 9999999)
            : (int) $request->query('seed', random_int(100000, 9999999));

        $filter = strtolower(trim((string) $request->query('filter', 'all'))); // all, online, available
        $country = trim((string) $request->query('country', ''));
        $gender = strtolower(trim((string) $request->query('gender', '')));
        $search = trim((string) $request->query('search', ''));

        // Bidirectional block list
        $blockedIds = [];
        if (($config['filter_blocked_banned_users'] ?? true) && Schema::hasTable('blocked_users')) {
            $blockedByMe = BlockedUser::where('user_id', $viewer->id)->pluck('blocked_user_id')->all();
            $blockedMe = BlockedUser::where('blocked_user_id', $viewer->id)->pluck('user_id')->all();
            $blockedIds = array_values(array_unique(array_merge($blockedByMe, $blockedMe)));
        }

        // Users currently busy in an active or ringing call
        $inCallUserIds = [];
        if (Schema::hasTable('video_call_requests')) {
            $ringTimeout = max(10, (int) ($config['max_incoming_call_ring_time'] ?? 45));
            $activeRequests = VideoCallRequest::whereIn('status', [
                    VideoCallRequest::STATUS_RINGING,
                    VideoCallRequest::STATUS_ACCEPTED,
                ])
                ->where(function ($q) use ($ringTimeout) {
                    $q->where('status', VideoCallRequest::STATUS_ACCEPTED)
                      ->orWhere('created_at', '>=', now()->subSeconds($ringTimeout + 5));
                })
                ->get(['caller_id', 'receiver_id']);

            foreach ($activeRequests as $req) {
                $inCallUserIds[] = (int) $req->caller_id;
                $inCallUserIds[] = (int) $req->receiver_id;
            }
        }
        if (Schema::hasTable('video_call_sessions')) {
            $activeSessions = VideoCallSession::whereIn('status', [
                    VideoCallSession::STATUS_CONNECTING,
                    VideoCallSession::STATUS_ACTIVE,
                ])
                ->get(['caller_id', 'receiver_id']);
            foreach ($activeSessions as $sess) {
                $inCallUserIds[] = (int) $sess->caller_id;
                $inCallUserIds[] = (int) $sess->receiver_id;
            }
        }
        $inCallUserIds = array_values(array_unique($inCallUserIds));

        $excludedIds = array_values(array_unique(array_merge([$viewer->id], $blockedIds, $inCallUserIds)));

        // Recently viewed users in last 30 mins (deprioritized so same user doesn't repeat first)
        $recentlyViewedIds = [];
        if (Schema::hasTable('random_discovery_logs')) {
            $recentlyViewedIds = RandomDiscoveryLog::where('viewer_id', $viewer->id)
                ->where('viewed_at', '>=', now()->subMinutes(30))
                ->orderByDesc('viewed_at')
                ->limit(40)
                ->pluck('viewed_user_id')
                ->unique()
                ->values()
                ->all();
        }

        // Active live streams map for Live Status badge
        $liveHostIds = [];
        if (Schema::hasTable('live_streams')) {
            try {
                $liveHostIds = LiveStream::where('status', 'live')->pluck('user_id')->map(fn ($id) => (int) $id)->all();
            } catch (\Throwable $e) {
                $liveHostIds = [];
            }
        }

        $query = User::query()
            ->leftJoin('user_availabilities as ua', 'ua.user_id', '=', 'users.id')
            ->select([
                'users.id',
                'users.account_id',
                'users.name',
                'users.display_name',
                'users.nickname',
                'users.avatar',
                'users.cover_photo',
                'users.age',
                'users.gender',
                'users.country',
                'users.country_flag',
                'users.city',
                'users.introduction',
                'users.is_verified',
                'users.is_online',
                'users.is_busy',
                'users.online_status',
                'users.last_seen_at',
                'users.video_call_rate',
                'users.level',
                'ua.is_online as ua_is_online',
                'ua.availability as ua_availability',
                'ua.last_seen as ua_last_seen',
            ])
            ->whereNull('users.deleted_at')
            ->where('users.is_active', true)
            ->where('users.is_locked', false)
            ->whereNotIn('users.id', $excludedIds);

        // Exclude banned / suspended users
        if ($config['filter_blocked_banned_users'] ?? true) {
            $query->where(function ($q) {
                $q->whereNull('users.ban_type')
                  ->orWhere('users.ban_type', '')
                  ->orWhere('users.ban_type', 'none');
            })->where(function ($q) {
                $q->whereNull('users.banned_until')
                  ->orWhere('users.banned_until', '<=', now());
            })->where(function ($q) {
                $q->whereNull('users.status')
                  ->orWhereNotIn('users.status', ['banned', 'suspended', 'inactive', 'deleted']);
            });
        }

        // Exclude admin accounts
        $query->where(function ($q) {
            $q->whereNull('users.email')->orWhere('users.email', 'not like', 'admin@%');
        })->where('users.account_id', '!=', '1000000001');

        // Minimum profile requirements from Admin Panel
        if ($config['min_profile_require_avatar'] ?? false) {
            $query->whereNotNull('users.avatar')->where('users.avatar', '!=', '');
        }
        if ($config['min_profile_require_bio'] ?? false) {
            $query->whereNotNull('users.introduction')->where('users.introduction', '!=', '');
        }
        if ($config['min_profile_require_age'] ?? false) {
            $query->whereNotNull('users.age')->where('users.age', '>=', 18);
        }

        // Eligibility: When Admin enables "Include Offline Users in Random Discovery",
        // all active (non-busy, non-DND, non-banned, non-blocked) users are included dynamically.
        // Otherwise, only strictly Online & Available users are returned.
        $includeOffline = (bool) ($config['include_offline_users_in_random_discovery'] ?? false);
        if ($includeOffline) {
            $query->where(function ($q) {
                $q->whereNull('ua.id')
                  ->orWhereNotIn('ua.availability', [
                      UserAvailability::STATUS_BUSY,
                      UserAvailability::STATUS_DND,
                  ]);
            })->where(function ($b) {
                $b->whereNull('users.is_busy')->orWhere('users.is_busy', false);
            });
        } else {
            $query->where(function ($q) {
                $q->where(function ($q1) {
                    $q1->where('ua.is_online', true)
                       ->where('ua.availability', UserAvailability::STATUS_AVAILABLE);
                })->orWhere(function ($q2) {
                    $q2->whereNull('ua.id')
                       ->where('users.is_online', true)
                       ->where(function ($b) {
                           $b->whereNull('users.is_busy')->orWhere('users.is_busy', false);
                       })
                       ->where(function ($s) {
                           $s->whereNull('users.online_status')
                             ->orWhereIn('users.online_status', ['online', 'available', 'active']);
                       });
                });
            });
        }

        // Optional Country Filter (if enabled by Admin Policy)
        if (($config['country_filter_enabled'] ?? true) && $country !== '' && strtolower($country) !== 'all') {
            $query->where('users.country', 'like', $country);
        }

        // Optional Gender Filter (if enabled by Admin Policy)
        if (($config['gender_filter_enabled'] ?? true) && in_array($gender, ['male', 'female', 'other'], true)) {
            $query->whereRaw('LOWER(users.gender) = ?', [$gender]);
        }

        // Search Filter (Name, Country, Account ID)
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('users.name', 'like', "%{$search}%")
                  ->orWhere('users.display_name', 'like', "%{$search}%")
                  ->orWhere('users.country', 'like', "%{$search}%")
                  ->orWhere('users.account_id', 'like', "%{$search}%");
            });
        }

        // Count totals before pagination
        $totalEligible = (clone $query)->count();

        // Anti-repetition seeded random ordering
        $randomSortingEnabled = (bool) ($config['random_sorting_enabled'] ?? true);
        if (!empty($recentlyViewedIds)) {
            $placeholders = implode(',', array_map('intval', $recentlyViewedIds));
            $query->orderByRaw("CASE WHEN users.id IN ({$placeholders}) THEN 1 ELSE 0 END ASC");
        }

        if ($randomSortingEnabled) {
            // Deterministic seeded hash per session so pagination never duplicates or repeats first user
            $driver = DB::getDriverName();
            if ($driver === 'mysql' || $driver === 'mariadb') {
                $query->orderByRaw('CRC32(CONCAT(users.id, "-", ?)) ASC', [$seed]);
            } else {
                // SQLite / Postgres fallback deterministic pseudo-random expression
                $query->orderByRaw('((users.id * 1103515245 + ?) % 2147483647) ASC', [$seed]);
            }
        } else {
            $query->orderByDesc('ua.last_seen')->orderByDesc('users.last_seen_at');
        }

        $offset = ($page - 1) * $perPage;
        $rows = $query->skip($offset)->take($perPage)->get();

        // Build clean public DTOs (no private information exposed)
        $users = $rows->map(function ($u) use ($liveHostIds, $includeOffline) {
            return $this->formatDiscoveryCard($u, in_array((int) $u->id, $liveHostIds, true), $includeOffline);
        })->values();

        // Available countries list for filter dropdown
        $availableCountries = User::where('is_active', true)
            ->whereNotNull('country')
            ->where('country', '!=', '')
            ->distinct()
            ->orderBy('country')
            ->limit(60)
            ->pluck('country')
            ->values();

        return response()->json([
            'status'  => true,
            'message' => 'Available users retrieved successfully.',
            'data'    => [
                'users'               => $users,
                'online_count'        => $totalEligible,
                'available_count'     => $totalEligible,
                'seed'                => $seed,
                'filter'              => $filter,
                'available_countries' => $availableCountries,
                'pagination'          => [
                    'current_page' => $page,
                    'per_page'     => $perPage,
                    'total'        => $totalEligible,
                    'last_page'    => max(1, (int) ceil($totalEligible / $perPage)),
                    'has_more'     => ($offset + $users->count()) < $totalEligible,
                ],
                'config'              => $this->publicDiscoveryConfig($config),
            ],
        ]);
    }

    /**
     * GET /api/random-users/profile/{id}
     * Returns full public profile details for a discovered user & records discovery log.
     */
    public function profile(Request $request, $id): JsonResponse
    {
        $viewer = $this->authenticate($request);
        if (!$viewer) {
            return response()->json([
                'status'  => false,
                'message' => 'Authentication required.',
            ], 401);
        }

        $target = User::where('id', $id)
            ->orWhere('account_id', $id)
            ->first();

        if (!$target || !$target->is_active || $target->is_locked) {
            return response()->json([
                'status'  => false,
                'message' => 'User profile is unavailable.',
            ], 404);
        }

        // Block check
        $isBlocked = false;
        if (Schema::hasTable('blocked_users')) {
            $isBlocked = BlockedUser::where(function ($q) use ($viewer, $target) {
                $q->where('user_id', $viewer->id)->where('blocked_user_id', $target->id);
            })->orWhere(function ($q) use ($viewer, $target) {
                $q->where('user_id', $target->id)->where('blocked_user_id', $viewer->id);
            })->exists();
        }

        if ($isBlocked) {
            return response()->json([
                'status'  => false,
                'message' => 'This profile is unavailable.',
                'code'    => 'USER_BLOCKED',
            ], 403);
        }

        // Record view in random_discovery_logs
        if ((int) $viewer->id !== (int) $target->id && Schema::hasTable('random_discovery_logs')) {
            RandomDiscoveryLog::create([
                'viewer_id'      => $viewer->id,
                'viewed_user_id' => $target->id,
                'viewed_at'      => now(),
            ]);
        }

        $avail = Schema::hasTable('user_availabilities')
            ? UserAvailability::where('user_id', $target->id)->first()
            : null;

        $isOnline = $avail ? (bool) $avail->is_online : (bool) $target->is_online;
        $availability = $avail ? $avail->availability : ($isOnline ? ($target->is_busy ? 'busy' : 'available') : 'offline');
        $lastSeen = $avail?->last_seen ?? $target->last_seen_at ?? $target->last_active_at;

        $isFollowed = false;
        if (Schema::hasTable('user_follows')) {
            $isFollowed = UserFollow::where('follower_id', $viewer->id)
                ->where('following_id', $target->id)
                ->exists();
        }

        $isLive = false;
        if (Schema::hasTable('live_streams')) {
            try {
                $isLive = LiveStream::where('user_id', $target->id)->where('status', 'live')->exists();
            } catch (\Throwable $e) {}
        }

        $config = CallSetting::getAllConfig();

        return response()->json([
            'status'  => true,
            'message' => 'Profile loaded successfully.',
            'data'    => [
                'id'               => (int) $target->id,
                'user_id'          => (string) ($target->account_id ?: $target->id),
                'account_id'       => (string) ($target->account_id ?: $target->id),
                'name'             => (string) ($target->display_name ?: $target->name ?: 'User'),
                'avatar_url'       => $this->secureAvatarUrl($target),
                'cover_photo_url'  => $target->cover_photo_url ?? null,
                'gallery_urls'     => $target->gallery_urls ?? [],
                'age'              => $target->age ? (int) $target->age : null,
                'gender'           => $target->gender ? strtolower((string) $target->gender) : null,
                'country'          => (string) ($target->country ?: 'Global'),
                'country_flag'     => (string) ($target->country_flag ?: $this->countryToFlag($target->country)),
                'city'             => (string) ($target->city ?: ''),
                'bio'              => (string) ($target->introduction ?: ''),
                'is_verified'      => (bool) $target->is_verified,
                'is_online'        => $isOnline,
                'availability'     => $availability,
                'can_receive_call' => $isOnline && $availability === UserAvailability::STATUS_AVAILABLE,
                'is_live'          => $isLive,
                'last_active'      => $lastSeen ? $lastSeen->diffForHumans() : 'Recently',
                'last_seen_at'     => $lastSeen ? $lastSeen->toIso8601String() : null,
                'video_call_rate'  => (int) ($target->video_call_rate ?: ($config['video_call_rate_per_minute'] ?? 100)),
                'audio_call_rate'  => (int) ($config['audio_call_rate_per_minute'] ?? 100),
                'level'            => (int) ($target->level ?: 1),
                'is_followed'      => $isFollowed,
                'is_blocked'       => false,
                'video_call_enabled' => (bool) ($config['video_call_enabled'] ?? true),
                'voice_call_enabled' => (bool) ($config['voice_call_enabled'] ?? true),
                'max_ring_time'      => (int) ($config['max_incoming_call_ring_time'] ?? 45),
            ],
        ]);
    }

    /**
     * GET /api/user/availability
     * Get authenticated user's current availability state.
     */
    public function getAvailability(Request $request): JsonResponse
    {
        $user = $this->authenticate($request);
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Authentication required.'], 401);
        }

        $record = UserAvailability::firstOrCreate(
            ['user_id' => $user->id],
            [
                'is_online'    => (bool) $user->is_online,
                'availability' => $user->is_online ? UserAvailability::STATUS_AVAILABLE : UserAvailability::STATUS_OFFLINE,
                'last_seen'    => now(),
            ]
        );

        return response()->json([
            'status' => true,
            'data'   => [
                'user_id'      => (int) $user->id,
                'is_online'    => (bool) $record->is_online,
                'availability' => $record->availability,
                'last_seen'    => $record->last_seen?->toIso8601String(),
            ],
        ]);
    }

    /**
     * POST /api/user/availability
     * Update authenticated user's availability (available, busy, dnd, offline) and broadcast real-time event.
     */
    public function updateAvailability(Request $request): JsonResponse
    {
        $user = $this->authenticate($request);
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Authentication required.'], 401);
        }

        $validated = $request->validate([
            'availability' => 'required|string|in:available,busy,dnd,offline',
            'is_online'    => 'nullable|boolean',
        ]);

        $availability = strtolower($validated['availability']);
        $isOnline = array_key_exists('is_online', $validated)
            ? (bool) $validated['is_online']
            : ($availability !== UserAvailability::STATUS_OFFLINE);

        $record = UserAvailability::syncStatus($user, $availability, $isOnline);

        // Broadcast corresponding real-time Reverb event
        $eventName = match ($record->availability) {
            UserAvailability::STATUS_OFFLINE   => 'user.offline',
            UserAvailability::STATUS_BUSY      => 'user.busy',
            UserAvailability::STATUS_AVAILABLE => 'user.available',
            default                            => $record->is_online ? 'user.online' : 'user.offline',
        };

        try {
            broadcast(new UserAvailabilityUpdated($user, $eventName, (bool) $record->is_online, $record->availability));
            if ($record->is_online && $eventName === 'user.available') {
                broadcast(new UserAvailabilityUpdated($user, 'user.online', true, $record->availability));
            }
        } catch (\Throwable $e) {
            // Non-blocking broadcast fallback
        }

        return response()->json([
            'status'  => true,
            'message' => 'Availability updated successfully.',
            'data'    => [
                'user_id'      => (int) $user->id,
                'is_online'    => (bool) $record->is_online,
                'availability' => $record->availability,
                'last_seen'    => $record->last_seen?->toIso8601String(),
            ],
        ]);
    }

    protected function touchViewerHeartbeat(User $viewer): void
    {
        if (!Schema::hasTable('user_availabilities')) {
            return;
        }
        $existing = UserAvailability::where('user_id', $viewer->id)->first();
        if (!$existing) {
            UserAvailability::syncStatus($viewer, UserAvailability::STATUS_AVAILABLE, true);
        } else {
            $status = $existing->availability === UserAvailability::STATUS_OFFLINE
                ? UserAvailability::STATUS_AVAILABLE
                : $existing->availability;
            $existing->update([
                'is_online'    => true,
                'availability' => $status,
                'last_seen'    => now(),
            ]);
        }
    }

    protected function formatDiscoveryCard(object $u, bool $isLive, bool $includeOffline = false): array
    {
        $actualOnline = isset($u->ua_is_online) ? (bool) $u->ua_is_online : (bool) $u->is_online;
        $actualAvailability = $u->ua_availability ?: ($actualOnline ? ($u->is_busy ? 'busy' : 'available') : 'offline');

        $displayOnline = $includeOffline ? true : $actualOnline;
        $displayAvailability = $includeOffline
            ? ($actualAvailability === 'busy' || $actualAvailability === 'dnd' ? $actualAvailability : 'available')
            : $actualAvailability;

        return [
            'id'                 => (int) $u->id,
            'user_id'            => (string) ($u->account_id ?: $u->id),
            'account_id'         => (string) ($u->account_id ?: $u->id),
            'name'               => (string) ($u->display_name ?: $u->name ?: 'User'),
            'avatar_url'         => $this->secureAvatarUrl($u),
            'age'                => $u->age ? (int) $u->age : null,
            'gender'             => $u->gender ? strtolower((string) $u->gender) : null,
            'country'            => (string) ($u->country ?: 'Global'),
            'country_flag'       => (string) ($u->country_flag ?: $this->countryToFlag($u->country)),
            'city'               => (string) ($u->city ?: ''),
            'bio'                => (string) ($u->introduction ?: ''),
            'is_online'          => $displayOnline,
            'is_actually_online' => $actualOnline,
            'availability'       => $displayAvailability,
            'is_live'            => $isLive,
            'is_verified'        => (bool) ($u->is_verified ?? false),
            'video_call_rate'    => (int) ($u->video_call_rate ?: 100),
            'level'              => (int) ($u->level ?: 1),
            'last_seen_at'       => $u->ua_last_seen ?? $u->last_seen_at,
        ];
    }

    protected function secureAvatarUrl(object $u): string
    {
        $raw = $u->avatar ?? '';
        if (!$raw) {
            return url('uploads/app/logo.png');
        }
        if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://')) {
            return $raw;
        }
        return url(ltrim($raw, '/'));
    }

    protected function countryToFlag(?string $country): string
    {
        $map = [
            'bangladesh'     => '🇧🇩',
            'india'          => '🇮🇳',
            'pakistan'       => '🇵🇰',
            'united states'  => '🇺🇸',
            'usa'            => '🇺🇸',
            'united kingdom' => '🇬🇧',
            'uk'             => '🇬🇧',
            'canada'         => '🇨🇦',
            'australia'      => '🇦🇺',
            'saudi arabia'   => '🇸🇦',
            'uae'            => '🇦🇪',
            'malaysia'       => '🇲🇾',
            'indonesia'      => '🇮🇩',
            'philippines'    => '🇵🇭',
            'turkey'         => '🇹🇷',
            'germany'        => '🇩🇪',
            'france'         => '🇫🇷',
            'italy'          => '🇮🇹',
            'brazil'         => '🇧🇷',
            'nepal'          => '🇳🇵',
        ];
        return $map[strtolower(trim((string) $country))] ?? '🌐';
    }

    protected function publicDiscoveryConfig(array $config): array
    {
        return [
            'random_discovery_enabled'   => (bool) ($config['random_discovery_enabled'] ?? true),
            'video_call_enabled'         => (bool) ($config['video_call_enabled'] ?? true),
            'voice_call_enabled'         => (bool) ($config['voice_call_enabled'] ?? true),
            'max_incoming_call_ring_time'=> (int) ($config['max_incoming_call_ring_time'] ?? 45),
            'available_users_per_page'   => (int) ($config['available_users_per_page'] ?? 20),
            'random_sorting_enabled'     => (bool) ($config['random_sorting_enabled'] ?? true),
            'country_filter_enabled'                    => (bool) ($config['country_filter_enabled'] ?? true),
            'gender_filter_enabled'                     => (bool) ($config['gender_filter_enabled'] ?? true),
            'include_offline_users_in_random_discovery' => (bool) ($config['include_offline_users_in_random_discovery'] ?? false),
        ];
    }
}
