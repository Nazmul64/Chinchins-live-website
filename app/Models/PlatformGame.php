<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlatformGame extends Model
{
    use HasFactory;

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
        'min_bet_coins'     => 'integer',
        'max_bet_coins'     => 'integer',
        'rtp_percent'       => 'decimal:2',
        'is_enabled'        => 'boolean',
        'show_in_live_room' => 'boolean',
        'is_featured'       => 'boolean',
        'sort_order'        => 'integer',
        'total_plays'       => 'integer',
        'total_bet_coins'   => 'integer',
        'total_win_coins'   => 'integer',
    ];

    protected $appends = ['play_url'];

    public function getPlayUrlAttribute(): string
    {
        if (!empty($this->launch_url)) {
            return $this->launch_url;
        }
        return url('/games/' . $this->slug . '/play');
    }

    public function bets(): HasMany
    {
        return $this->hasMany(PlatformGameBet::class, 'game_id');
    }
}
