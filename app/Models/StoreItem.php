<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StoreItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'type',
        'name',
        'format',
        'asset_url',
        'thumbnail_url',
        'coin_price',
        'validity_days',
        'is_recommended',
        'is_active',
        'is_global_app_theme',
        'primary_color',
        'background_color',
        'sort_order',
    ];

    protected $casts = [
        'coin_price'          => 'integer',
        'validity_days'       => 'integer',
        'is_recommended'      => 'boolean',
        'is_active'           => 'boolean',
        'is_global_app_theme' => 'boolean',
        'sort_order'          => 'integer',
    ];

    protected $appends = ['full_asset_url', 'full_thumbnail_url'];

    public function getFullAssetUrlAttribute(): ?string
    {
        return $this->asset_url ? CoinPackage::resolveAssetUrl($this->asset_url) : null;
    }

    public function getFullThumbnailUrlAttribute(): ?string
    {
        $src = $this->thumbnail_url ?: $this->asset_url;
        return $src ? CoinPackage::resolveAssetUrl($src) : null;
    }
}
