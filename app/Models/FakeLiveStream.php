<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FakeLiveStream extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'stream_type',
        'room_name',
        'thumbnail_url',
        'stream_url',
        'source_type',
        'viewer_count',
        'is_streaming',
    ];

    protected $casts = [
        'viewer_count' => 'integer',
        'is_streaming' => 'boolean',
    ];

    protected $appends = ['full_thumbnail_url', 'full_stream_url'];

    public function getFullThumbnailUrlAttribute(): ?string
    {
        return $this->thumbnail_url ? CoinPackage::resolveAssetUrl($this->thumbnail_url) : null;
    }

    public function getFullStreamUrlAttribute(): ?string
    {
        return $this->stream_url ? CoinPackage::resolveAssetUrl($this->stream_url) : null;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
