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

    public function getFullMediaUrlAttribute(): string
    {
        return CoinPackage::resolveAssetUrl($this->media_url);
    }

    public function getFullThumbnailUrlAttribute(): string
    {
        return CoinPackage::resolveAssetUrl($this->thumbnail_url ?: $this->media_url);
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
