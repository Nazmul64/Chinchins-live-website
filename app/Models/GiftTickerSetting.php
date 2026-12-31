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
        'pk_battle_media_path',
        'pk_left_color',
        'pk_right_color',
        'pk_show_emblem',
        'pk_emblem_width_percent',
        'pk_emblem_height',
        'pk_avatar_size',
        'border_color',
        'border_width',
        'border_radius',
        'text_color',
        'username_color',
        'gift_name_color',
        'banner_height',
        'banner_width_percent',
        'ticker_avatar_size',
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
        'banner_width_percent'        => 'integer',
        'ticker_avatar_size'          => 'integer',
        'pk_emblem_width_percent'     => 'integer',
        'pk_emblem_height'            => 'integer',
        'pk_avatar_size'              => 'integer',
        'display_duration_ms'         => 'integer',
        'queue_limit'                 => 'integer',
        'combo_enabled'               => 'boolean',
        'combo_window_ms'             => 'integer',
        'show_go_button'              => 'boolean',
        'pk_show_emblem'              => 'boolean',
        'host_income_percent'         => 'integer',
        'platform_commission_percent' => 'integer',
        'settings_json'               => 'array',
    ];

    protected $appends = ['banner_media_url', 'pk_battle_media_url'];

    public static function current(): self
    {
        return static::firstOrCreate([], [
            'enabled'              => true,
            'background_type'      => 'video',
            'banner_media_path'    => 'uploads/gift_ticker/crimson-banner-with-gold-ornament-original.webm',
            'pk_battle_media_path' => 'uploads/gift_ticker/pk-battle-wings-emblem-original.webm',
            'pk_left_color'        => '#E11D48',
            'pk_right_color'       => '#2563EB',
            'pk_show_emblem'       => true,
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

    public function getPkBattleMediaUrlAttribute(): ?string
    {
        if (empty($this->pk_battle_media_path)) {
            return null;
        }
        if (str_starts_with($this->pk_battle_media_path, 'http')) {
            return $this->pk_battle_media_path;
        }
        return url('/' . ltrim($this->pk_battle_media_path, '/')) . '?v=' . ($this->updated_at?->timestamp ?? 1);
    }
}
