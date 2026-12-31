<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GiftTickerSetting extends Model
{
    protected $table = 'gift_ticker_settings';

    protected $fillable = [
        'enabled',
        'position',
        'background_type',
        'background_value',
        'banner_media_path',
        'border_color',
        'border_width',
        'border_radius',
        'text_color',
        'username_color',
        'gift_name_color',
        'banner_height',
        'display_duration_ms',
        'queue_limit',
        'combo_enabled',
        'combo_window_ms',
        'animation_type',
        'show_go_button',
        'host_income_percent',
        'platform_commission_percent',
        'settings_json',
    ];

    protected $casts = [
        'enabled'                     => 'boolean',
        'border_width'                => 'integer',
        'border_radius'               => 'integer',
        'banner_height'               => 'integer',
        'display_duration_ms'         => 'integer',
        'queue_limit'                 => 'integer',
        'combo_enabled'               => 'boolean',
        'combo_window_ms'             => 'integer',
        'show_go_button'              => 'boolean',
        'host_income_percent'         => 'integer',
        'platform_commission_percent' => 'integer',
        'settings_json'               => 'array',
    ];

    protected $appends = ['banner_media_url'];

    public static function current(): self
    {
        return static::firstOrCreate([], [
            'enabled'           => true,
            'background_type'   => 'video',
            'banner_media_path' => 'uploads/gift_ticker/crimson-banner-with-gold-ornament-original.webm',
        ]);
    }

    public function getBannerMediaUrlAttribute(): ?string
    {
        if (empty($this->banner_media_path)) {
            return null;
        }
        if (str_starts_with($this->banner_media_path, 'http')) {
            return $this->banner_media_path;
        }
        return url('/' . ltrim($this->banner_media_path, '/')) . '?v=' . ($this->updated_at?->timestamp ?? 1);
    }
}
