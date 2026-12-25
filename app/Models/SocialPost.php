<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SocialPost extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'user_id',
        'type',
        'caption',
        'media_url',
        'thumbnail_url',
        'duration_seconds',
        'privacy',
        'post_source',
        'likes_count',
        'comments_count',
        'views_count',
        'reports_count',
        'is_active',
    ];

    protected $casts = [
        'duration_seconds' => 'integer',
        'likes_count'      => 'integer',
        'comments_count'   => 'integer',
        'views_count'      => 'integer',
        'reports_count'    => 'integer',
        'is_active'        => 'boolean',
    ];

    protected $appends = ['full_media_url', 'full_thumbnail_url'];

    private function resolveLocalOrRemoteUrl(?string $raw): string
    {
        if (empty($raw)) {
            return '';
        }
        $clean = str_replace('\\', '/', trim($raw));
        $origin = app()->runningInConsole() ? rtrim((string) config('app.url'), '/') : rtrim(request()->getSchemeAndHttpHost(), '/');

        if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
            $path = ltrim((string) (parse_url($clean, PHP_URL_PATH) ?: ''), '/');
            if ($path !== '' && is_file(public_path($path))) {
                return $origin . '/' . $path;
            }
            return $clean;
        }

        $rel = ltrim($clean, '/');
        if (is_file(public_path($rel))) {
            return $origin . '/' . $rel;
        }
        return CoinPackage::resolveAssetUrl($clean);
    }

    public function getFullMediaUrlAttribute(): string
    {
        return $this->resolveLocalOrRemoteUrl($this->media_url);
    }

    public function getFullThumbnailUrlAttribute(): string
    {
        return $this->resolveLocalOrRemoteUrl($this->thumbnail_url ?: $this->media_url);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function comments()
    {
        return $this->hasMany(SocialPostComment::class, 'social_post_id')->latest();
    }

    public function likes()
    {
        return $this->hasMany(SocialPostLike::class, 'social_post_id');
    }
}
