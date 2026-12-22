<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlatformGame extends Model
{
    use HasFactory;

    protected $table = 'platform_games';

    protected $fillable = [
        'slug',
        'name',
        'category',
        'icon_emoji',
        'accent_color',
        'thumbnail_url',
        'launch_url',
        'description',
        'min_bet_coins',
        'max_bet_coins',
        'rtp_percent',
        'is_enabled',
        'show_in_live_room',
        'is_featured',
        'sort_order',
        'total_plays',
        'total_bet_coins',
        'total_win_coins',
    ];

    protected $casts = [
        'rtp_percent'       => 'decimal:2',
        'min_bet_coins'     => 'integer',
        'max_bet_coins'     => 'integer',
        'is_enabled'        => 'boolean',
        'show_in_live_room' => 'boolean',
        'is_featured'       => 'boolean',
        'sort_order'        => 'integer',
        'total_plays'       => 'integer',
        'total_bet_coins'   => 'integer',
        'total_win_coins'   => 'integer',
    ];

    protected $appends = ['game_key', 'banner_gradient'];

    public function getGameKeyAttribute(): string
    {
        return (string) $this->slug;
    }

    public function getBannerGradientAttribute(): string
    {
        $c = $this->accent_color ?: '#7c3aed';
        return "linear-gradient(135deg, {$c}, #1e1b4b)";
    }

    public function getEffectiveLaunchUrlAttribute(): string
    {
        return url('/games/play/' . $this->slug);
    }

    public function rounds(): HasMany
    {
        return $this->hasMany(PlatformGameRound::class, 'game_key', 'slug');
    }
}
