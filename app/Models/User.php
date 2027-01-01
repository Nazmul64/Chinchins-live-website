<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'account_id',
        'first_name',
        'last_name',
        'name',
        'display_name',
        'nickname',
        'phone',
        'email',
        'password',
        'deleted_at',
        'deleted_reason',
        'deleted_by',
        'avatar',
        'cover_photo',
        'gallery_images',
        'is_verified',
        'is_active',
        'is_online',
        'current_status',
        'last_active_at',
        'last_seen_at',
        'online_status',
        'fcm_token',
        'device_token',
        'device_type',
        'is_locked',
        'locked_reason',
        'locked_at',
        'unlocked_at',
        'level',
        'country',
        'country_flag',
        'currency_code',
        'currency_symbol',
        'city',
        'gender',
        'age',
        'introduction',
        'languages',
        'tags',
        'relationship_goal_id',
        'video_call_rate',
        'coins',
        'wallet_balance',
        'received_coins',
        'free_calls_used',
        'free_messages_used',
        'free_messages_limit',
        'is_busy',
        'auto_call_enabled',
        'is_free_caller',
        'close_friends_count',
        'role_id',
        'status',
        'charm_level',
        'last_login_at',
        'failed_login_attempts',
        'locked_until',
        'avatar_frame',
        'is_fake',
        'ban_type',
        'banned_until',
        'ban_reason',
        'is_live_banned',
        'live_banned_at',
        'live_ban_reason',
    ];

    /**
     * The model's default values for attributes.
     *
     * @var array
     */
    protected $attributes = [
        'coins'              => 0,
        'received_coins'     => 0,
        'wallet_balance'     => 0,
        'level'              => 1,
        'is_active'          => true,
        'is_locked'          => false,
        'is_online'          => false,
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'avatar_url',
        'cover_photo_url',
        'gallery_image_urls',
        'display_name',
        'display_id',
        'uid',
        'is_online',
        'status_text',
        'profile_picture',
        'photos',
        'gallery',
        'kyc_status',
        'country_flag',
        'country_code',
        'display_age',
        'display_level',
        'interest_tags',
        'speaking_languages',
        'avatar_frame_url',
        'base_frame_url',
        'frame_url',
        'active_avatar_frame_url',
        'rank_badge_frame_url',
        'rank_badge_icon_url',
        'total_earned_coins',
        'current_level',
        'level_info',
        'badge_color',
        'badge_icon',
        'profile_base',
        'i_like',
        'like_me',
        'i_like_count',
        'like_me_count',
        'likes_count',
        'relationship_goal',
    ];

    public function relationshipGoal()
    {
        return $this->belongsTo(RelationshipGoal::class, 'relationship_goal_id');
    }

    public function getRelationshipGoalAttribute(): ?array
    {
        if (empty($this->relationship_goal_id)) {
            return null;
        }
        $goal = $this->relationLoaded('relationshipGoal')
            ? $this->getRelation('relationshipGoal')
            : RelationshipGoal::find($this->relationship_goal_id);
        if (!$goal) {
            return null;
        }
        return [
            'id' => $goal->id,
            'icon' => $goal->icon,
            'title' => $goal->title,
            'description' => $goal->description,
        ];
    }

    /**
     * User's presence and heartbeat session.
     */
    public function presence()
    {
        return $this->hasOne(UserPresence::class);
    }

    /**
     * User's KYC identity verification record.
     */
    public function kycVerification()
    {
        return $this->hasOne(KycVerification::class)->latestOfMany();
    }

    /**
     * User's KYC verification history.
     */
    public function kycVerifications()
    {
        return $this->hasMany(KycVerification::class)->latest();
    }

    /**
     * Currently active Live Stream (if user is streaming as host).
     */
    public function activeLiveStream()
    {
        return $this->hasOne(LiveStream::class, 'host_id')
            ->whereIn('live_streams.status', ['live', 'active'])
            ->latestOfMany('id');
    }

    /**
     * All Live Streams hosted by user.
     */
    public function liveStreams()
    {
        return $this->hasMany(LiveStream::class, 'host_id')->latest();
    }


    /**
     * Instance memoization caches for high-performance sub-millisecond serialization.
     */
    protected ?string $_cachedKycStatus = null;
    protected ?int $_cachedTotalEarnedCoins = null;
    protected ?ProfileBase $_cachedProfileBase = null;
    protected ?array $_cachedLevelInfo = null;

    /**
     * Accessor for user's KYC verification status.
     * Values: 'approved' | 'pending' | 'rejected' | 'not_submitted'
     */
    public function getKycStatusAttribute(): string
    {
        if ($this->_cachedKycStatus !== null) {
            return $this->_cachedKycStatus;
        }

        if ($this->relationLoaded('kycVerification')) {
            return $this->_cachedKycStatus = ($this->kycVerification?->status ?? ($this->is_verified ? 'approved' : 'not_submitted'));
        }

        return $this->_cachedKycStatus = ($this->is_verified ? 'approved' : 'not_submitted');
    }

    /**
     * Accessor for online status boolean.
     * True if user is active, not locked, and not explicitly marked offline.
     */
    public function getIsOnlineAttribute(): bool
    {
        if ($this->is_locked || !$this->is_active) {
            return false;
        }

        if ($this->online_status === 'offline' || $this->current_status === 'offline') {
            return false;
        }

        if (in_array($this->online_status, ['online', 'available', 'busy', 'in_call', 'in_live', 'busy_call']) ||
            in_array($this->current_status, ['online', 'available', 'busy', 'in_call', 'in_live', 'busy_call'])) {
            return true;
        }

        if ($this->last_seen_at && $this->last_seen_at->greaterThanOrEqualTo(now()->subMinutes(5))) {
            return true;
        }

        return false;
    }

    /**
     * Check if user is actively available to receive a video or audio call.
     * True ONLY IF online AND status is available AND not currently in call or live broadcast.
     */
    public function getIsAvailableAttribute(): bool
    {
        if (!$this->is_online || $this->is_locked || !$this->is_active) {
            return false;
        }

        $currentStatus = $this->current_status ?? $this->online_status ?? 'available';
        if (in_array($currentStatus, ['in_call', 'in_live', 'busy_call', 'busy', 'offline'])) {
            return false;
        }

        return !$this->isBusy();
    }

    /**
     * Accessor for human-readable status text.
     * Returns: 'Available' | 'In Call' | 'In Live' | 'Busy' | 'Offline' | 'Locked'
     */
    public function getStatusTextAttribute(): string
    {
        if ($this->is_locked) {
            return 'Locked';
        }

        if (!$this->is_active) {
            return 'Inactive';
        }

        $st = $this->current_status ?? $this->online_status;

        if ($st === 'in_live') {
            return 'In Live';
        }

        if ($st === 'in_call' || $st === 'busy_call') {
            return 'In Call';
        }

        if ($st === 'busy') {
            return 'Busy';
        }

        if ($this->is_online) {
            return 'Available';
        }

        return 'Offline';
    }

    /**
     * Helper alias for profile_picture.
     */
    public function getProfilePictureAttribute(): ?string
    {
        return $this->avatar_url;
    }

    /**
     * Accessor for wallet balance (coins/gems).
     */
    public function getWalletBalanceAttribute(): int
    {
        return (int) ($this->coins ?? $this->gems ?? 0);
    }

    /**
     * Accessor for default call rate per minute.
     */
    public function getCallRatePerMinuteAttribute(): int
    {
        return (int) ($this->video_call_rate ?: 100);
    }

    /**
     * Helper alias for photos.
     */
    public function getPhotosAttribute(): array
    {
        return $this->gallery_image_urls;
    }

    /**
     * Helper alias for gallery.
     */
    public function getGalleryAttribute(): array
    {
        return $this->gallery_image_urls;
    }

    /**
     * Helper alias for interest_tags.
     */
    public function getInterestTagsAttribute(): array
    {
        $tags = $this->tags;
        if (!empty($tags) && is_array($tags)) {
            return array_values(array_filter($tags));
        }
        return ['late night fun', 'fun show baby', 'sexy body'];
    }

    /**
     * Helper alias for speaking_languages.
     */
    public function getSpeakingLanguagesAttribute(): array
    {
        $langs = $this->languages;
        if (!empty($langs) && is_array($langs)) {
            return array_values(array_filter($langs));
        }
        return ['English', 'Spanish'];
    }





    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at'   => 'datetime',
            'password'            => 'hashed',
            'gallery_images'      => 'array',
            'languages'           => 'array',
            'tags'                => 'array',
            'is_verified'         => 'boolean',
            'is_active'           => 'boolean',
            'last_seen_at'        => 'datetime',
            'is_locked'           => 'boolean',
            'locked_at'           => 'datetime',
            'unlocked_at'         => 'datetime',
            'age'                 => 'integer',
            'video_call_rate'     => 'integer',
            'coins'               => 'integer',
            'free_calls_used'     => 'integer',
            'is_free_caller'      => 'boolean',
            'close_friends_count' => 'integer',
        ];
    }

    /**
     * Accessor for is_busy boolean.
     * Returns true ONLY if user is currently broadcasting a live stream or in an active call.
     */
    public function getIsBusyAttribute(): bool
    {
        return $this->isBusy();
    }

    /**
     * Real-time check if user is currently busy in an active video/audio call session or live broadcast.
     * Automatically clears stale/hanging is_busy flags so user is never locked out from calls.
     */
    public function isBusy(): bool
    {
        // 1. Check if user is currently broadcasting an active live stream as host
        if (class_exists(\App\Models\LiveStream::class)) {
            $isLiveHost = \App\Models\LiveStream::where('host_id', $this->id)
                ->where('status', 'live')
                ->where('created_at', '>=', now()->subHours(12))
                ->exists();

            if ($isLiveHost) {
                return true;
            }
        }

        // 2. Check if user is in an active/connected call session that was touched in the last 3 minutes
        if (class_exists(\App\Models\CallSession::class)) {
            $hasActiveCall = \App\Models\CallSession::where(function ($q) {
                $q->where('caller_id', $this->id)
                  ->orWhere('receiver_id', $this->id);
            })
            ->whereIn('status', ['connected', 'active', 'ringing'])
            ->where('updated_at', '>=', now()->subMinutes(3))
            ->exists();

            if ($hasActiveCall) {
                return true;
            }
        }

        // 3. Self-heal stale flags if DB has is_busy=1 or status='busy' but no active call/stream exists
        if (!empty($this->attributes['is_busy']) || in_array($this->online_status, ['busy', 'in_call'])) {
            $this->attributes['is_busy'] = 0;
            if (in_array($this->online_status, ['busy', 'in_call'])) {
                $this->attributes['online_status'] = 'online';
            }
            try {
                \App\Models\User::where('id', $this->id)->update([
                    'is_busy'        => false,
                    'online_status'  => 'online',
                    'current_status' => 'available',
                ]);
            } catch (\Throwable $e) {}
        }

        return false;
    }

    /**
     * Check if user is designated as Free Caller / Free Host.
     */
    public function isFreeCaller(): bool
    {
        return (bool) ($this->is_free_caller ?? false);
    }

    /**
     * Check if user is eligible for free trial call or is a designated Free Host.
     */
    public function isEligibleForFreeCall(): bool
    {
        // 1. If designated as Free Caller / Free Host by Admin, always eligible
        if ($this->isFreeCaller()) {
            return true;
        }

        // 2. Otherwise check global free trial settings for new users
        $config = CallSetting::getAllConfig();
        if (!$config['is_free_call_enabled']) {
            return false;
        }

        $limit = (int) ($config['free_calls_per_user'] ?? 1);
        return ($this->free_calls_used ?: 0) < $limit;
    }

    /**
     * Mark a free trial call as used (only for regular users, not free hosts).
     */
    public function markFreeCallUsed(): void
    {
        if (!$this->isFreeCaller()) {
            $this->increment('free_calls_used');
            $this->refresh();
        }
    }

    /**
     * User's deposit requests.
     */
    public function depositRequests()
    {
        return $this->hasMany(DepositRequest::class);
    }

    /**
     * User's withdrawal requests.
     */
    public function withdrawRequests()
    {
        return $this->hasMany(WithdrawRequest::class);
    }

    /**
     * User's coin transaction history.
     */
    public function coinTransactions()
    {
        return $this->hasMany(CoinTransaction::class)->latest();
    }

    /**
     * Add coins to user balance and log transaction.
     */
    public function addCoins(int $amount, string $type = 'admin_add', ?string $description = null, ?string $referenceId = null): self
    {
        $this->increment('coins', $amount);
        $this->refresh();

        // Sync with Wallet balance
        $wallet = $this->getOrCreateWallet();
        $wallet->increment('balance', $amount);

        $this->coinTransactions()->create([
            'type' => $type,
            'amount' => $amount,
            'balance_after' => $this->coins,
            'description' => $description ?: "Added {$amount} coins",
            'reference_id' => $referenceId,
        ]);

        return $this;
    }

    /**
     * Deduct coins from user balance and log transaction.
     */
    public function deductCoins(int $amount, string $type = 'admin_deduct', ?string $description = null, ?string $referenceId = null): bool
    {
        if ($this->coins < $amount) {
            return false;
        }

        $this->decrement('coins', $amount);
        $this->refresh();

        // Sync with Wallet balance
        $wallet = $this->getOrCreateWallet();
        if ($wallet->balance >= $amount) {
            $wallet->decrement('balance', $amount);
        }

        $this->coinTransactions()->create([
            'type' => $type,
            'amount' => -$amount,
            'balance_after' => $this->coins,
            'description' => $description ?: "Deducted {$amount} coins",
            'reference_id' => $referenceId,
        ]);

        return true;
    }

    /**
     * Get user's withdrawable beans balance.
     */
    public function getBeansBalanceAttribute(): int
    {
        if (isset($this->received_coins) && (int)$this->received_coins > 0) {
            return (int) $this->received_coins;
        }
        $wallet = $this->wallet;
        if ($wallet && (int)$wallet->earnings > 0) {
            return (int) $wallet->earnings;
        }
        return (int) ($this->coins ?? 0);
    }

    /**
     * Deduct / Hold beans for withdrawal request.
     */
    public function deductBeans(int $amount, string $type = 'withdraw_hold', ?string $description = null, ?string $referenceId = null): bool
    {
        $currentBeans = $this->beans_balance;
        if ($currentBeans < $amount) {
            return false;
        }

        if (isset($this->received_coins) && (int)$this->received_coins >= $amount) {
            $this->decrement('received_coins', $amount);
            $wallet = $this->getOrCreateWallet();
            if ($wallet->earnings >= $amount) {
                $wallet->decrement('earnings', $amount);
            }
        } else {
            $this->decrement('coins', $amount);
            $wallet = $this->getOrCreateWallet();
            if ($wallet->balance >= $amount) {
                $wallet->decrement('balance', $amount);
            }
        }

        $this->refresh();

        $this->coinTransactions()->create([
            'type' => $type,
            'amount' => -$amount,
            'balance_after' => $this->beans_balance,
            'description' => $description ?: "Held {$amount} beans for withdrawal",
            'reference_id' => $referenceId,
        ]);

        return true;
    }

    /**
     * Refund held beans back to user balance on withdrawal rejection.
     */
    public function addBeans(int $amount, string $type = 'withdraw_refund', ?string $description = null, ?string $referenceId = null): self
    {
        if (isset($this->received_coins)) {
            $this->increment('received_coins', $amount);
            $wallet = $this->getOrCreateWallet();
            $wallet->increment('earnings', $amount);
        } else {
            $this->increment('coins', $amount);
            $wallet = $this->getOrCreateWallet();
            $wallet->increment('balance', $amount);
        }

        $this->refresh();

        $this->coinTransactions()->create([
            'type' => $type,
            'amount' => $amount,
            'balance_after' => $this->beans_balance,
            'description' => $description ?: "Refunded {$amount} beans",
            'reference_id' => $referenceId,
        ]);

        return $this;
    }

    /**
     * Auto generate unique 10-12 digit Account ID on creation.
     */
    protected static function booted(): void
    {
        static::creating(function ($user) {
            if (empty($user->account_id)) {
                $user->account_id = static::generateUniqueAccountId();
            }

            if (empty($user->name)) {
                $user->name = trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? ''));
            }

            if (empty($user->nickname)) {
                $user->nickname = $user->name ?: ('User' . substr($user->account_id, -4));
            }

            if ($user->gallery_images === null) {
                $user->gallery_images = [];
            }

            if ($user->languages === null) {
                $user->languages = [];
            }

            if ($user->tags === null) {
                $user->tags = [];
            }
        });
    }

    /**
     * Generate unique 8-digit numeric string for account_id (e.g. 84920183).
     */
    public static function generateUniqueAccountId(): string
    {
        do {
            // Generate 8-digit unique random number (10000000 - 99999999)
            $accountId = (string) random_int(10000000, 99999999);
        } while (static::where('account_id', $accountId)->exists());

        return $accountId;
    }

    /**
     * Accessor for 8-digit Display / Account ID.
     */
    public function getDisplayIdAttribute(): string
    {
        return !empty($this->account_id) ? (string) $this->account_id : (string) $this->id;
    }

    /**
     * Accessor for UID alias.
     */
    public function getUidAttribute(): string
    {
        return !empty($this->account_id) ? (string) $this->account_id : (string) $this->id;
    }

    /**
     * Helper to resolve full URL for any image path.
     * Serves directly from public/uploads folder without requiring symlinks.
     */
    public static function resolveImageUrl(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $cleanPath = ltrim($path, '/');

        if (str_starts_with($cleanPath, 'uploads/')) {
            return url($cleanPath);
        }

        if (str_starts_with($cleanPath, 'profile/') || str_starts_with($cleanPath, 'profiles/') || str_starts_with($cleanPath, 'payment_gateways/')) {
            return url('uploads/' . $cleanPath);
        }

        if (str_starts_with($cleanPath, 'storage/')) {
            $withoutStorage = substr($cleanPath, 8);
            return url('uploads/' . $withoutStorage);
        }

        if (str_starts_with($cleanPath, 'assets/')) {
            return url($cleanPath);
        }

        return url('uploads/' . $cleanPath);
    }

    /**
     * Accessor for full Avatar URL with comprehensive multi-source fallbacks.
     */
    public function getAvatarUrlAttribute(): ?string
    {
        if (!empty($this->avatar)) {
            return static::resolveImageUrl($this->avatar);
        }

        // Fallback 1: Check gallery_images if user uploaded profile photos
        $gallery = $this->gallery_images;
        if (!empty($gallery) && is_array($gallery) && count($gallery) > 0) {
            $firstImg = $gallery[0] ?? (is_array($gallery) ? current($gallery) : null);
            if (!empty($firstImg)) {
                return static::resolveImageUrl($firstImg);
            }
        }

        // Fallback 2: Check cover_photo
        if (!empty($this->cover_photo)) {
            return static::resolveImageUrl($this->cover_photo);
        }

        // Fallback 3: Check KYC verification selfie or front photo
        if ($this->relationLoaded('kycVerification') && $this->kycVerification) {
            if (!empty($this->kycVerification->selfie_image_url)) {
                return $this->kycVerification->selfie_image_url;
            }
            if (!empty($this->kycVerification->front_image_url)) {
                return $this->kycVerification->front_image_url;
            }
        }

        // Fallback 4: Platform default avatar image (replaced automatically once user uploads a photo)
        return url('assets/images/default_avatar.png');
    }

    /**
     * Accessor for formatted display level (e.g. Lv4 or dynamically computed from coins).
     */
    public function getDisplayLevelAttribute(): string
    {
        if (!empty($this->level)) {
            $lvl = trim($this->level);
            return str_starts_with(strtoupper($lvl), 'LV') ? $lvl : 'Lv' . $lvl;
        }

        $levelNum = $this->level_info['current_level'] ?? 1;
        return 'Lv' . ($levelNum > 0 ? $levelNum : 1);
    }

    /**
     * Accessor for full Cover Photo URL.
     */
    public function getCoverPhotoUrlAttribute(): ?string
    {
        if (!empty($this->cover_photo)) {
            return static::resolveImageUrl($this->cover_photo);
        }

        return null;
    }

    /**
     * Accessor for full URLs of gallery images.
     */
    public function getGalleryImageUrlsAttribute(): array
    {
        $images = $this->gallery_images;
        if (!is_array($images)) {
            return [];
        }

        return array_values(array_filter(array_map(function ($img) {
            return static::resolveImageUrl($img);
        }, $images)));
    }

    /**
     * Accessor for display name (Nickname preferred, then Name).
     */
    public function getDisplayNameAttribute(): string
    {
        return $this->attributes['display_name'] ?? ($this->nickname ?: ($this->name ?: trim(($this->first_name ?? '') . ' ' . ($this->last_name ?? ''))));
    }

    /**
     * Gifts received by this user (as host / streamer / profile owner).
     */
    public function receivedGifts()
    {
        return $this->hasMany(UserGift::class, 'user_id');
    }

    /**
     * Gifts sent by this user to others.
     */
    public function sentGifts()
    {
        return $this->hasMany(UserGift::class, 'sender_id');
    }

    /**
     * In-app notifications for this user.
     */
    public function notifications()
    {
        return $this->hasMany(Notification::class, 'user_id')->latest();
    }

    /**
     * Push notifications sent to or related to this user.
     */
    public function pushNotifications()
    {
        return $this->hasMany(PushNotification::class, 'user_id');
    }

    /**
     * Profile views where this user was visited as host/owner.
     */
    public function profileVisitors()
    {
        return $this->hasMany(ProfileView::class, 'host_id')->latest('viewed_at');
    }

    /**
     * Profile views performed by this user.
     */
    public function profileViews()
    {
        return $this->hasMany(ProfileView::class, 'viewer_id')->latest('viewed_at');
    }

    /**
     * Chat messages sent by this user.
     */
    public function sentMessages()
    {
        return $this->hasMany(ChatMessage::class, 'sender_id');
    }

    /**
     * Chat messages received by this user.
     */
    public function receivedMessages()
    {
        return $this->hasMany(ChatMessage::class, 'receiver_id');
    }

    /**
     * User's wallet (Sender coin balance & Host earnings).
     */
    public function wallet()
    {
        return $this->hasOne(Wallet::class, 'user_id');
    }

    /**
     * Helper to get or create user's wallet.
     */
    public function getOrCreateWallet(): Wallet
    {
        $wallet = $this->wallet;
        if (!$wallet) {
            $wallet = Wallet::create([
                'user_id'  => $this->id,
                'balance'  => (int) ($this->coins ?? 0),
                'earnings' => 0,
            ]);
        }
        return $wallet;
    }

    /**
     * Get all worldwide countries list with name, ISO codes, emoji flag, and dial code.
     *
     * @return array<int, array{name: string, code: string, iso3: string, flag: string, dial_code: string}>
     */
    public static function getAllCountries(): array
    {
        return \App\Services\CountryService::all();
    }

    /**
     * Convert country name or code to 2-letter ISO code.
     */
    public static function countryNameToIso(?string $country): string
    {
        return \App\Services\CountryService::toIso($country);
    }

    /**
     * Convert 2-letter ISO Country Code or country name to Flag Emoji.
     */
    public static function countryCodeToEmoji(string $code): string
    {
        return \App\Services\CountryService::toFlag($code);
    }

    /**
     * Resolve country flag emoji.
     */
    public static function resolveCountryFlag(?string $country): string
    {
        return \App\Services\CountryService::toFlag($country);
    }

    /**
     * Resolve country 2-letter ISO code.
     */
    public static function resolveCountryCode(?string $country): string
    {
        return \App\Services\CountryService::toIso($country);
    }

    /**
     * Resolve country dial code.
     */
    public static function resolveDialCode(?string $country): string
    {
        return \App\Services\CountryService::toDialCode($country);
    }

    /**
     * Accessor for 2-letter Country Code.
     */
    public function getCountryCodeAttribute(): string
    {
        return \App\Services\CountryService::toIso($this->country);
    }

    /**
     * Accessor for Country Flag Emoji (e.g. 🇧🇩, 🇵🇰, 🇮🇳, 🇳🇵, 🇵🇭).
     */
    public function getCountryFlagAttribute(): string
    {
        if (!empty($this->attributes['country_flag'])) {
            return $this->attributes['country_flag'];
        }
        return \App\Services\CountryService::toFlag($this->country);
    }

    /**
     * Accessor for total lifetime earned coins (from calls, gifts, and wallet earnings).
     */
     public function getTotalEarnedCoinsAttribute(): int
     {
         if ($this->_cachedTotalEarnedCoins !== null) {
             return $this->_cachedTotalEarnedCoins;
         }

         $earned = (int) ($this->attributes['total_earned_coins'] ?? 0);
         $userCoins = (int) ($this->attributes['coins'] ?? 0);
         $receivedCoins = (int) ($this->attributes['received_coins'] ?? 0);

         // 1. Direct wallet earnings or balance (load wallet if not eager-loaded)
         $walletEarnings = 0;
         $walletBalance = 0;
         $wallet = $this->relationLoaded('wallet') ? $this->wallet : $this->wallet()->first();
         if ($wallet) {
             $walletEarnings = (int) ($wallet->earnings ?? 0);
             $walletBalance = (int) ($wallet->balance ?? 0);
         }

         $highestCoinCount = max($earned, $userCoins, $receivedCoins, $walletEarnings, $walletBalance);
         if ($highestCoinCount > 0) {
             return $this->_cachedTotalEarnedCoins = $highestCoinCount;
         }

         // 2. If user has an explicit level configured, use that base requirement instantly
         if (!empty($this->attributes['level']) && (int) $this->attributes['level'] > 0) {
             $base = ProfileBase::getBaseForLevel((int) $this->attributes['level']);
             if ($base && $base->required_coins > 0) {
                 return $this->_cachedTotalEarnedCoins = (int) $base->required_coins;
             }
         }

         return $this->_cachedTotalEarnedCoins = 0;
     }

     /**
      * Accessor for user's active ProfileBase model.
      */
     public function getProfileBaseAttribute(): ?ProfileBase
     {
         if ($this->_cachedProfileBase !== null) {
             return $this->_cachedProfileBase;
         }

         $earnedCoins = $this->total_earned_coins;
         $explicitLevel = !empty($this->attributes['level']) ? (int) $this->attributes['level'] : (!empty($this->attributes['current_level']) ? (int) $this->attributes['current_level'] : null);

         $base = ProfileBase::getBaseForCoins($earnedCoins);
         if ($explicitLevel !== null && $explicitLevel > 0) {
             $explicitBase = ProfileBase::getBaseForLevel($explicitLevel);
             if ($explicitBase && ($base === null || $explicitBase->level > $base->level)) {
                 $base = $explicitBase;
             }
         }

         return $this->_cachedProfileBase = ($base ?? ProfileBase::getBaseForLevel(1) ?? ProfileBase::getBaseForLevel(0));
     }

     /**
      * Accessor for resolved Current Level number.
      */
     public function getCurrentLevelAttribute(): int
     {
         return (int) ($this->profile_base?->level ?? $this->attributes['current_level'] ?? $this->attributes['level'] ?? 1);
     }

     /**
      * Accessor for Likes given by this user (I Like).
      */
     public function getILikeAttribute(): int
     {
         try {
             return (int) ($this->likesGiven()->sum('likes_count') ?: $this->likesGiven()->count() ?: 0);
         } catch (\Throwable $e) {
             return 0;
         }
     }

     /**
      * Accessor for Likes received by this user (Like Me).
      */
     public function getLikeMeAttribute(): int
     {
         try {
             return (int) ($this->likesReceived()->sum('likes_count') ?: $this->likesReceived()->count() ?: 0);
         } catch (\Throwable $e) {
             return 0;
         }
     }

     /**
      * Accessor for i_like_count.
      */
     public function getILikeCountAttribute(): int
     {
         return $this->getILikeAttribute();
     }

     /**
      * Accessor for like_me_count.
      */
     public function getLikeMeCountAttribute(): int
     {
         return $this->getLikeMeAttribute();
     }

     /**
      * Accessor for total likes received.
      */
     public function getLikesReceivedCountAttribute(): int
     {
         return $this->getLikeMeAttribute();
     }

     /**
      * Accessor for total likes given.
      */
     public function getLikesGivenCountAttribute(): int
     {
         return $this->getILikeAttribute();
     }

     /**
      * Accessor for total likes_count.
      */
     public function getLikesCountAttribute(): int
     {
         return $this->getLikeMeAttribute();
     }

     /**
      * Accessor for full Avatar Frame URL — ONLY returns frames actually owned/equipped by THIS user.
      * Never assigns a shared/fake default frame to users who have not purchased SVIP or a frame.
      */
     public function getAvatarFrameUrlAttribute(): ?string
     {
         // 1. User's own equipped SVIP Shop / Gallery item
         try {
             if (\Illuminate\Support\Facades\Schema::hasTable('svip_point_redemptions')) {
                 $equipped = \Illuminate\Support\Facades\DB::table('svip_point_redemptions')
                     ->where('user_id', $this->id)
                     ->where('is_equipped', true)
                     ->orderByDesc('updated_at')
                     ->first();
                 if ($equipped && !empty($equipped->media_url)) {
                     return static::resolveImageUrl($equipped->media_url);
                 }
             }
         } catch (\Throwable $e) {}

         // 2. Direct custom equipped avatar_frame column on this user
         if (!empty($this->attributes['avatar_frame'])) {
             return static::resolveImageUrl($this->attributes['avatar_frame']);
         }

         // 3. User's OWN active non-expired SVIP Membership frame/badge
         try {
             if (\Illuminate\Support\Facades\Schema::hasTable('user_svip_memberships')) {
                 $activeSvip = \Illuminate\Support\Facades\DB::table('user_svip_memberships')
                     ->where('user_id', $this->id)
                     ->where('current_status', 'active')
                     ->where(function ($q) {
                         $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                     })
                     ->orderByDesc('id')
                     ->first();
                 if ($activeSvip && !empty($activeSvip->svip_level_id)) {
                     $lvl = \Illuminate\Support\Facades\DB::table('svip_levels')
                         ->where('id', $activeSvip->svip_level_id)
                         ->first();
                     if ($lvl && !empty($lvl->badge_icon)) {
                         return static::resolveImageUrl($lvl->badge_icon);
                     }
                     if (\Illuminate\Support\Facades\Schema::hasTable('svip_assets')) {
                         $asset = \Illuminate\Support\Facades\DB::table('svip_assets')
                             ->where('svip_level_id', $activeSvip->svip_level_id)
                             ->where('asset_type', 'avatar_frame')
                             ->where('status', true)
                             ->orderByDesc('id')
                             ->first();
                         if ($asset && !empty($asset->asset_url)) {
                             return static::resolveImageUrl($asset->asset_url);
                         }
                     }
                 }
             }
         } catch (\Throwable $e) {}

         return null;
     }

     /**
      * Alias for Base Frame URL (strictly per-user owned frame only).
      */
     public function getBaseFrameUrlAttribute(): ?string
     {
         return $this->getAvatarFrameUrlAttribute();
     }

     /**
      * Alias for Frame URL.
      */
     public function getFrameUrlAttribute(): ?string
     {
         return $this->getAvatarFrameUrlAttribute();
     }

     /**
      * Alias for Active Avatar Frame URL.
      */
     public function getActiveAvatarFrameUrlAttribute(): ?string
     {
         return $this->getAvatarFrameUrlAttribute();
     }

     /**
      * Accessor for active Period Rank Badge Frame URL (if user holds a rank badge).
      */
     public function getRankBadgeFrameUrlAttribute(): ?string
     {
         $badge = $this->getActivePeriodRankBadge();
         return $badge?->avatar_frame_url;
     }

     /**
      * Accessor for active Period Rank Badge Icon URL (if user holds a rank badge).
      */
     public function getRankBadgeIconUrlAttribute(): ?string
     {
         $badge = $this->getActivePeriodRankBadge();
         return $badge?->badge_icon_url;
     }

     /**
      * Resolve user's active Period Rank Badge from in-memory cache.
      */
     public function getActivePeriodRankBadge(): ?PeriodRankBadge
     {
         $allBadges = PeriodRankBadge::allCachedBadges();
         if ($allBadges->isEmpty()) {
             return null;
         }

         $userCoins = (int) ($this->attributes['coins'] ?? $this->coins ?? 0);
         $totalEarned = (int) ($this->attributes['total_earned_coins'] ?? $this->total_earned_coins ?? $userCoins);

         // Check if user qualifies for any configured rank badge (Rich / Charm)
         $matchingBadge = $allBadges->first(function ($badge) use ($userCoins, $totalEarned) {
             if (!$badge->is_active) {
                 return false;
             }
             if ($badge->rank_position == 1 && ($userCoins >= $badge->min_required_coins || $totalEarned >= $badge->min_required_coins)) {
                 return true;
             }
             return false;
         });

         return $matchingBadge;
     }

     /**
      * Accessor for Badge Color.
      */
     public function getBadgeColorAttribute(): string
     {
         return $this->profile_base?->badge_color ?? '#f59e0b';
     }

     /**
      * Accessor for Badge Icon (e.g. crown, gem, star, fire, bolt).
      */
     public function getBadgeIconAttribute(): string
     {
         return $this->profile_base?->badge_icon ?? 'star';
     }

     /**
      * Accessor for comprehensive Level & Progression summary.
      */
     public function getLevelInfoAttribute(): array
     {
         if ($this->_cachedLevelInfo !== null) {
             return $this->_cachedLevelInfo;
         }

         $earnedCoins = (int) ($this->attributes['total_earned_coins'] ?? $this->total_earned_coins ?? $this->coins ?? 0);
         $currentLevel = (int) ($this->attributes['current_level'] ?? $this->current_level ?? $this->attributes['level'] ?? 1);

         return $this->_cachedLevelInfo = ProfileBase::calculateLevelProgress($earnedCoins, $currentLevel);
     }

     /**
      * Accessor for formatted user level (e.g. 'Lv.1', 'Lv.5') — strictly real DB level, never fake.
      */
     public function getLevelAttribute(): string
     {
         return 'Lv.' . $this->getLevelNumberAttribute();
     }

     /**
      * Accessor for numeric level integer — parses real DB users.level (handles '1', 'Lv.5', 'Lv10').
      */
     public function getLevelNumberAttribute(): int
     {
         $rawStr = (string) ($this->attributes['level'] ?? '1');
         $digits = preg_replace('/[^0-9]/', '', $rawStr);
         $parsed = $digits !== '' ? (int) $digits : 1;
         return max(1, $parsed);
     }




    /**
     * Accessor for user age with fallback.
     */
    public function getDisplayAgeAttribute(): int
    {
        if (!empty($this->age) && (int) $this->age > 0) {
            return (int) $this->age;
        }

        // Deterministic age based on ID for consistent UI display (20 - 32)
        return 20 + ($this->id % 13);
    }

    /**
     * Users that this user has blocked.
     */
    public function blockedUsers()
    {
        return $this->hasMany(BlockedUser::class, 'user_id');
    }

    /**
     * Users that blocked this user.
     */
    public function blockedBy()
    {
        return $this->hasMany(BlockedUser::class, 'blocked_user_id');
    }

    /**
     * Check if this user has blocked target user.
     */
    public function hasBlocked(int|User $targetUser): bool
    {
        $targetId = $targetUser instanceof User ? $targetUser->id : $targetUser;
        return $this->blockedUsers()->where('blocked_user_id', $targetId)->exists();
    }

    /**
     * Check if this user is blocked by target user.
     */
    public function isBlockedBy(int|User $targetUser): bool
    {
        $targetId = $targetUser instanceof User ? $targetUser->id : $targetUser;
        return $this->blockedBy()->where('user_id', $targetId)->exists();
    }

    /**
     * Reports filed by this user.
     */
    public function reportsMade()
    {
        return $this->hasMany(UserReport::class, 'reporter_id');
    }

    /**
     * Reports filed against this user.
     */
    public function reportsReceived()
    {
        return $this->hasMany(UserReport::class, 'reported_user_id');
    }

    /**
     * Role assigned to this administrative user.
     */
    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * Individual permission overrides for this user.
     */
    public function userPermissions()
    {
        return $this->hasMany(UserPermission::class);
    }

    /**
     * Activity audit logs performed by this user.
     */
    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class)->latest();
    }

    /**
     * Login history records for this user.
     */
    public function loginHistories()
    {
        return $this->hasMany(LoginHistory::class)->latest();
    }

    /**
     * Check if user has a specific permission.
     */
    public function hasPermission(string $permissionSlug): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        try {
            return app(\App\Services\PermissionService::class)->hasPermission($this, $permissionSlug);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Check if user has any of the given permissions.
     */
    public function hasAnyPermission(array $permissionSlugs): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        try {
            return app(\App\Services\PermissionService::class)->hasAnyPermission($this, $permissionSlugs);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Check if user has a given role slug.
     */
    public function hasRole(string|array $roleSlug): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        try {
            return app(\App\Services\PermissionService::class)->hasRole($this, $roleSlug);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Check if user is Super Admin.
     */
    public function isSuperAdmin(): bool
    {
        $email = strtolower(trim($this->email ?? ''));
        if (in_array($email, ['admin@gmail.com', 'admin@chinchins.live', 'nazmul@gmail.com', 'admin@admin.com']) || $this->id === 1 || ($this->account_id ?? '') === '1000000001') {
            return true;
        }

        try {
            return app(\App\Services\PermissionService::class)->isSuperAdmin($this);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Check if user is Sub Admin.
     */
    public function isSubAdmin(): bool
    {
        return $this->role && $this->role->slug === 'sub-admin';
    }

    /**
     * Check if user is Manager.
     */
    public function isManager(): bool
    {
        return $this->role && $this->role->slug === 'manager';
    }

    /**
     * Check if user is Employee.
     */
    public function isEmployee(): bool
    {
        return $this->role && $this->role->slug === 'employee';
    }

    /**
     * Check if user can access admin panel.
     */
    public function canAccessAdmin(): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if ($this->role_id !== null || !empty($this->is_admin)) {
            return ($this->status ?? 'active') === 'active' && !$this->is_locked;
        }

        return false;
    }

    /**
     * Hosted Party Rooms.
     */
    public function hostedPartyRooms()
    {
        return $this->hasMany(PartyRoom::class, 'host_id');
    }

    /**
     * Party Room Seats occupied.
     */
    public function partyRoomSeats()
    {
        return $this->hasMany(PartyRoomSeat::class, 'user_id');
    }

    /**
     * Likes given by this user.
     */
    public function likesGiven()
    {
        return $this->hasMany(UserLike::class, 'sender_id');
    }

    /**
     * Likes received by this user.
     */
    public function likesReceived()
    {
        return $this->hasMany(UserLike::class, 'user_id');
    }

    /**
     * Default likes relationship alias.
     */
    public function likes()
    {
        return $this->hasMany(UserLike::class, 'user_id');
    }

    /**
     * Follow records where this user is being followed.
     */
    public function followerRecords()
    {
        return $this->hasMany(UserFollow::class, 'user_id');
    }

    /**
     * Follow records where this user is following others.
     */
    public function followingRecords()
    {
        return $this->hasMany(UserFollow::class, 'follower_id');
    }

    /**
     * Users who follow this user.
     */
    public function followers()
    {
        return $this->belongsToMany(User::class, 'user_follows', 'user_id', 'follower_id')->withTimestamps();
    }

    /**
     * Users who this user is following.
     */
    public function followings()
    {
        return $this->belongsToMany(User::class, 'user_follows', 'follower_id', 'user_id')->withTimestamps();
    }

    /**
     * Check if this user is followed by another user.
     */
    public function isFollowedBy($userId): bool
    {
        if (!$userId) return false;
        $id = $userId instanceof User ? $userId->id : (int) $userId;
        return $this->followerRecords()->where('follower_id', $id)->exists();
    }

    /**
     * Check if this user is following another user.
     */
    public function isFollowing($userId): bool
    {
        if (!$userId) return false;
        $id = $userId instanceof User ? $userId->id : (int) $userId;
        return $this->followingRecords()->where('user_id', $id)->exists();
    }

    /**
     * Conversations this user participates in.
     */
    public function conversations()
    {
        return $this->belongsToMany(Conversation::class, 'conversation_participants', 'user_id', 'conversation_id')
            ->withPivot('joined_at')
            ->withTimestamps();
    }

    /**
     * Registered mobile/web devices with FCM tokens for push notifications.
     */
    public function deviceRegistrations()
    {
        return $this->hasMany(DeviceRegistration::class, 'user_id');
    }

    /**
     * Host profile (Agency Host or Independent Host) if this user is a registered Host.
     */
    public function hostProfile()
    {
        return $this->hasOne(Host::class, 'user_id');
    }

    /**
     * Primary Agency owned by this user (if Agency Owner).
     */
    public function ownedAgency()
    {
        return $this->hasOne(Agency::class, 'owner_user_id')->latestOfMany();
    }

    /**
     * All Agencies owned by this user.
     */
    public function ownedAgencies()
    {
        return $this->hasMany(Agency::class, 'owner_user_id');
    }

    /**
     * Agency staff memberships for this user.
     */
    public function agencyStaffMemberships()
    {
        return $this->hasMany(AgencyStaff::class, 'user_id');
    }

    /**
     * Unified balance bridge for imported F:\game modules (maps directly to Chinchins Diamond `coins`).
     * Admins automatically get unlimited Free Test Mode credits when testing games.
     */
    public function getBalanceAttribute(): float
    {
        if ($this->canAccessAdmin()) {
            return 999999.0;
        }
        return (float) ($this->attributes['coins'] ?? $this->attributes['balance'] ?? 0);
    }

    public function setBalanceAttribute($value): void
    {
        if ($this->canAccessAdmin()) {
            return;
        }
        $val = max(0, (float) $value);
        $this->attributes['balance'] = $val;
        $this->attributes['coins'] = (int) round($val);
    }

    public function decrement($column, $amount = 1, array $extra = [])
    {
        if ($column === 'balance') {
            if ($this->canAccessAdmin()) {
                return 1; // Admin Free Test Mode — never deducts real coins
            }
            $res = parent::decrement('coins', $amount, $extra);
            parent::decrement('balance', $amount);
            return $res;
        }
        return parent::decrement($column, $amount, $extra);
    }

    public function increment($column, $amount = 1, array $extra = [])
    {
        if ($column === 'balance') {
            if ($this->canAccessAdmin()) {
                return 1; // Admin Free Test Mode
            }
            $res = parent::increment('coins', $amount, $extra);
            parent::increment('balance', $amount);
            return $res;
        }
        return parent::increment($column, $amount, $extra);
    }
}
