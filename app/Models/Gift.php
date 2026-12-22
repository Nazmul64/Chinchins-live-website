<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Gift extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'coins',
        'coin_price',
        'category',
        'gift_category_id',
        'image',
        'icon_url',
        'thumbnail_url',
        'animation_url',
        'animation_asset_url',
        'file_url',
        'animation_type',
        'format',
        'display_type',
        'sound_url',
        'sort_order',
        'is_active',
        'is_broadcast',
        'is_top_gift',
        'badge',
        'description',
    ];

    protected $casts = [
        'coins'        => 'integer',
        'coin_price'   => 'integer',
        'sort_order'   => 'integer',
        'is_active'    => 'boolean',
        'is_broadcast' => 'boolean',
        'is_top_gift'  => 'boolean',
    ];

    protected $appends = [
        'image',
        'image_url',
        'png_url',
        'svg_url',
        'icon_url',
        'file_url',
        'formatted_coins',
        'display_coins',
        'animation_full_url',
        'animation_asset_url',
        'slug',
    ];

    /**
     * Automatic Redis & In-Memory Cache Invalidation.
     */
    protected static function booted(): void
    {
        $clearCache = function ($gift) {
            \Illuminate\Support\Facades\Cache::forget('active_gifts_catalog');
            \Illuminate\Support\Facades\Cache::forget('full_gifts_catalog');
            if ($gift && isset($gift->id)) {
                \Illuminate\Support\Facades\Cache::forget("gift_item_{$gift->id}");
            }
            $categories = ['all', 'hot', 'lucky', 'svip', 'intimacy', 'wealth', 'festival', 'bag', 'popular', 'romantic', 'luxury', 'effects', 'vip'];
            foreach ($categories as $cat) {
                \Illuminate\Support\Facades\Cache::forget('api_gifts_catalog_data_' . $cat);
            }
        };

        static::saved($clearCache);
        static::deleted($clearCache);
    }

    /**
     * Get the full URL for the gift image (GIF, PNG, SVG, WebP).
     */
    public function getImageAttribute(): string
    {
        $src = $this->attributes['image'] ?? $this->attributes['icon_url'] ?? null;
        if (empty($src)) {
            return CoinPackage::resolveAssetUrl('uploads/gifts/diamond_ring_gift.png');
        }
        return CoinPackage::resolveAssetUrl($src);
    }

    /**
     * Get the full URL for the gift icon / image.
     */
    public function getImageUrlAttribute(): string
    {
        $src = $this->attributes['image'] ?? $this->attributes['icon_url'] ?? null;
        if (empty($src)) {
            return CoinPackage::resolveAssetUrl('uploads/gifts/diamond_ring_gift.png');
        }
        return CoinPackage::resolveAssetUrl($src);
    }

    /**
     * Get direct PNG image URL.
     */
    public function getPngUrlAttribute(): string
    {
        $src = $this->attributes['icon_url'] ?? $this->attributes['image'] ?? null;
        if (empty($src)) {
            return CoinPackage::resolveAssetUrl('uploads/gifts/diamond_ring_gift.png');
        }

        $pngPath = preg_replace('/\.svg(\?.*)?$/i', '.png$1', $src);
        return CoinPackage::resolveAssetUrl($pngPath);
    }

    /**
     * Get direct SVG vector URL.
     */
    public function getSvgUrlAttribute(): string
    {
        $src = $this->attributes['icon_url'] ?? $this->attributes['image'] ?? null;
        if (empty($src)) {
            return CoinPackage::resolveAssetUrl('uploads/gifts/diamond_ring_gift.svg');
        }

        $svgPath = preg_replace('/\.png(\?.*)?$/i', '.svg$1', $src);
        return CoinPackage::resolveAssetUrl($svgPath);
    }

    /**
     * Alias for icon_url accessor (returns full URL for icon/image).
     */
    public function getIconUrlAttribute(): string
    {
        $src = $this->attributes['icon_url'] ?? $this->attributes['image'] ?? null;
        if (empty($src)) {
            return CoinPackage::resolveAssetUrl('uploads/gifts/diamond_ring_gift.png');
        }
        return CoinPackage::resolveAssetUrl($src);
    }

    /**
     * Get full URL for animation / file_url (SVGA, JSON Lottie, WebP, SVG).
     */
    public function getFileUrlAttribute(): ?string
    {
        $src = $this->attributes['file_url'] ?? $this->attributes['animation_url'] ?? $this->attributes['icon_url'] ?? $this->attributes['image'] ?? null;
        if (empty($src)) {
            return null;
        }

        return CoinPackage::resolveAssetUrl($src);
    }

    /**
     * Alias for animation_full_url accessor.
     */
    public function getAnimationFullUrlAttribute(): ?string
    {
        return $this->getFileUrlAttribute();
    }

    /**
     * Getter for coin_price (fallback to coins).
     */
    public function getCoinPriceAttribute(): int
    {
        return (int) ($this->attributes['coin_price'] ?? $this->attributes['coins'] ?? 100);
    }

    /**
     * Getter for slug.
     */
    public function getSlugAttribute(): string
    {
        return $this->attributes['slug'] ?? \Illuminate\Support\Str::slug($this->name ?? 'gift');
    }

    /**
     * Getter for animation_asset_url.
     */
    public function getAnimationAssetUrlAttribute(): string
    {
        return $this->getFileUrlAttribute() ?? $this->getSvgUrlAttribute();
    }

    /**
     * Format coins for mobile app badges (e.g. 17700 -> 17.70K, 5550 -> 5.55K, 500 -> 500).
     */
    public function getFormattedCoinsAttribute(): string
    {
        return self::formatCoins($this->coins ?: $this->coin_price);
    }

    public function getDisplayCoinsAttribute(): string
    {
        return self::formatCoins($this->coins ?: $this->coin_price);
    }

    /**
     * Static coin formatter matching Chinchins Live UI.
     */
    public static function formatCoins($coins): string
    {
        $num = (float) $coins;
        if ($num >= 1000000) {
            $val = $num / 1000000;
            return (floor($val) == $val ? number_format($val, 0) : rtrim(rtrim(number_format($val, 2), '0'), '.')) . 'M';
        }
        if ($num >= 1000) {
            $val = $num / 1000;
            $formatted = number_format($val, 2);
            if (substr($formatted, -3) === '.00') {
                return number_format($val, 0) . 'K';
            }
            return $formatted . 'K';
        }
        return (string) (int) $num;
    }

    /**
     * Seed default gifts (disabled - gifts are managed manually via Admin Panel).
     */
    public static function seedDefaultGifts(): void
    {
        // No-op: Gifts are created manually via Admin Panel
    }

    /**
     * Relationship: User Gifts received.
     */
    public function userGifts()
    {
        return $this->hasMany(UserGift::class);
    }

    /**
     * Relationship: Live Gift Transactions.
     */
    public function giftTransactions()
    {
        return $this->hasMany(GiftTransaction::class, 'gift_id');
    }
}
