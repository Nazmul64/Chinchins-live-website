<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class UserFeaturePermission extends Model
{
    use HasFactory;

    public const FEATURE_CAMERA_FILTERS = 'camera_filters';
    public const FEATURE_BEAUTY_EFFECTS = 'beauty_effects';
    public const FEATURE_AR_EFFECTS = 'ar_effects';

    protected $table = 'user_feature_permissions';

    protected $fillable = [
        'user_id',
        'feature_key',
        'is_enabled',
        'granted_by',
        'granted_at',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'granted_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function granter()
    {
        return $this->belongsTo(User::class, 'granted_by');
    }

    protected static function cacheKey(int $userId): string
    {
        return "user_feature_permissions:{$userId}";
    }

    public static function clearUserCache(int $userId): void
    {
        Cache::forget(self::cacheKey($userId));
    }

    /**
     * Get all feature permissions for a user. Default is ALWAYS false (Disabled).
     */
    public static function getUserFeatures(int $userId): array
    {
        $defaults = [
            self::FEATURE_CAMERA_FILTERS => false,
            self::FEATURE_BEAUTY_EFFECTS => false,
            self::FEATURE_AR_EFFECTS     => false,
        ];

        if ($userId <= 0 || !Schema::hasTable('user_feature_permissions')) {
            return $defaults;
        }

        return Cache::remember(self::cacheKey($userId), 300, function () use ($userId, $defaults) {
            $rows = static::where('user_id', $userId)->pluck('is_enabled', 'feature_key')->toArray();
            foreach ($rows as $key => $val) {
                $defaults[$key] = (bool) $val;
            }
            return $defaults;
        });
    }

    /**
     * Check if a specific feature is enabled for a user (default false).
     */
    public static function isEnabled(int $userId, string $featureKey = self::FEATURE_CAMERA_FILTERS): bool
    {
        $features = static::getUserFeatures($userId);
        return (bool) ($features[$featureKey] ?? false);
    }

    /**
     * Grant or revoke a feature permission for a user.
     */
    public static function setFeature(int $userId, string $featureKey, bool $enabled, ?int $adminId = null): self
    {
        $record = static::updateOrCreate(
            [
                'user_id'     => $userId,
                'feature_key' => $featureKey,
            ],
            [
                'is_enabled' => $enabled,
                'granted_by' => $enabled ? $adminId : null,
                'granted_at' => $enabled ? now() : null,
            ]
        );

        static::clearUserCache($userId);

        return $record;
    }
}
