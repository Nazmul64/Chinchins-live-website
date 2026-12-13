<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;

class FacebookPixel extends Model
{
    use HasFactory;

    protected $table = 'facebook_pixels';

    protected $fillable = [
        'pixel_name',
        'pixel_id',
        'access_token',
        'enable_pixel',
        'enable_advanced_matching',
        'enable_capi',
        'test_event_code',
        'status',
        'notes',
    ];

    protected $hidden = [
        'access_token',
    ];

    protected $casts = [
        'enable_pixel'             => 'boolean',
        'enable_advanced_matching' => 'boolean',
        'enable_capi'              => 'boolean',
    ];

    public function landingPages(): BelongsToMany
    {
        return $this->belongsToMany(
            FacebookLandingPage::class,
            'facebook_landing_page_pixels',
            'pixel_id',
            'landing_page_id'
        )->withPivot(['is_primary', 'sort_order'])
         ->withTimestamps();
    }

    public function eventLogs(): HasMany
    {
        return $this->hasMany(LandingPageEventLog::class, 'pixel_id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function isOperational(): bool
    {
        return $this->status === 'active' && (bool) $this->enable_pixel;
    }

    public function canSendCapi(): bool
    {
        return $this->status === 'active'
            && (bool) $this->enable_capi
            && !empty($this->decrypted_access_token);
    }

    /**
     * Encrypt access token automatically when storing.
     */
    public function setAccessTokenAttribute(?string $value): void
    {
        $trimmed = $value !== null ? trim($value) : null;
        if ($trimmed === null || $trimmed === '') {
            $this->attributes['access_token'] = null;
            return;
        }

        // Ignore masked placeholder if accidentally submitted
        if (str_contains($trimmed, '••••')) {
            return;
        }

        $this->attributes['access_token'] = Crypt::encryptString($trimmed);
    }

    /**
     * Decrypt access token safely on server side only.
     */
    public function getDecryptedAccessTokenAttribute(): ?string
    {
        $raw = $this->attributes['access_token'] ?? null;
        if (empty($raw)) {
            return null;
        }

        try {
            return Crypt::decryptString($raw);
        } catch (\Throwable $e) {
            return $raw;
        }
    }

    public function hasAccessToken(): bool
    {
        return !empty($this->attributes['access_token']);
    }

    /**
     * Return masked access token for admin UI display (never expose raw secret).
     */
    public function getMaskedTokenAttribute(): string
    {
        $token = $this->decrypted_access_token;
        if (empty($token)) {
            return '';
        }

        $len = strlen($token);
        if ($len <= 10) {
            return str_repeat('•', $len);
        }

        return substr($token, 0, 5) . str_repeat('•', 10) . substr($token, -4);
    }
}
