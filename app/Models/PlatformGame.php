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
        if (!empty($this->launch_url)) {
            return str_starts_with($this->launch_url, 'http') ? $this->launch_url : url($this->launch_url);
        }

        $map = [
            'wingo'            => '/wingo',
            'k3'               => '/k3',
            'trx_wingo'        => '/trx-wingo',
            'trx-wingo'        => '/trx-wingo',
            'olympus'          => '/gates-of-olympus',
            'gates-of-olympus' => '/gates-of-olympus',
            'abyss_of_glory'   => '/abyss-of-glory',
            'abyss-of-glory'   => '/abyss-of-glory',
            'temple-of-fortune'=> '/temple-of-fortune',
            'big_bass'         => '/big-bass-splash',
            'big-bass-splash'  => '/big-bass-splash',
            'bonbon'           => '/bonbon-bonanza',
            'bonbon-bonanza'   => '/bonbon-bonanza',
            'boxing_king'      => '/boxing-king',
            'boxing-king'      => '/boxing-king',
            'burning_hot'      => '/burning-hot',
            'burning-hot'      => '/burning-hot',
            'card_games_21'    => '/card-games-21',
            'card-games-21'    => '/card-games-21',
            'crystal'          => '/crystal',
            'easter_slots'     => '/easter-slot',
            'easter-slot'      => '/easter-slot',
            'fortune_gems'     => '/fortune-gems-2',
            'fortune-gems-2'   => '/fortune-gems-2',
            'heads_or_tails'   => '/heads-or-tails',
            'heads-or-tails'   => '/heads-or-tails',
            'indian_poker'     => '/indian-poker',
            'indian-poker'     => '/indian-poker',
            'juice_slots'      => '/juice-slots',
            'juice-slots'      => '/juice-slots',
            'lucky_joker'      => '/lucky-joker-100',
            'lucky-joker-100'  => '/lucky-joker-100',
            'roman_slots'      => '/roman-slot',
            'roman-slot'       => '/roman-slot',
            'royal_emirates'   => '/royal-emirates',
            'royal-emirates'   => '/royal-emirates',
            'the_emirate'      => '/the-emirate',
            'the-emirate'      => '/the-emirate',
            'under_and_over_7' => '/under-and-over-7',
            'under-and-over-7' => '/under-and-over-7',
            'western_vault'    => '/western-slot',
            'western-slot'     => '/western-slot',
            'helicopterx'      => '/play/helicopterx',
            '1xaero'           => '/play/1xaero',
            'gems-mines'       => '/gems-mines',
            'elves-kingdom'    => '/elves-kingdom',
            'treasure-climb'   => '/treasure-climb',
            'super-ace-deluxe' => '/super-ace-deluxe',
        ];

        $slug = strtolower((string) $this->slug);
        return url($map[$slug] ?? ('/games/play/' . $this->slug));
    }

    public function rounds(): HasMany
    {
        return $this->hasMany(PlatformGameRound::class, 'game_key', 'slug');
    }
}
