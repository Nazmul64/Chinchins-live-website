<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserAvailability extends Model
{
    use HasFactory;

    protected $table = 'user_availabilities';

    public const STATUS_AVAILABLE = 'available';
    public const STATUS_BUSY      = 'busy';
    public const STATUS_DND       = 'dnd';
    public const STATUS_OFFLINE   = 'offline';

    protected $fillable = [
        'user_id',
        'is_online',
        'availability',
        'last_seen',
    ];

    protected $casts = [
        'is_online' => 'boolean',
        'last_seen' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Sync availability state for a user and keep legacy users table columns aligned.
     */
    public static function syncStatus(User $user, string $availability, ?bool $isOnline = null): self
    {
        $normalized = strtolower(trim($availability));
        if (!in_array($normalized, [self::STATUS_AVAILABLE, self::STATUS_BUSY, self::STATUS_DND, self::STATUS_OFFLINE], true)) {
            $normalized = self::STATUS_AVAILABLE;
        }

        $online = $isOnline ?? ($normalized !== self::STATUS_OFFLINE);
        if (!$online) {
            $normalized = self::STATUS_OFFLINE;
        }

        $now = now();

        $record = static::updateOrCreate(
            ['user_id' => $user->id],
            [
                'is_online'    => $online,
                'availability' => $normalized,
                'last_seen'    => $now,
            ]
        );

        // Keep legacy user fields in sync without breaking existing features
        $user->forceFill([
            'is_online'     => $online,
            'is_busy'       => $normalized === self::STATUS_BUSY,
            'online_status' => $normalized === self::STATUS_AVAILABLE ? 'online' : $normalized,
            'last_seen_at'  => $now,
            'last_active_at'=> $now,
        ])->saveQuietly();

        return $record;
    }
}
