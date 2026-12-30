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
        'thumbnail_updated_at',
        'launch_url',
        'description',
        'min_bet_coins',
        'max_bet_coins',
        'rtp_percent',
        'is_enabled',
        'is_master_active',
        'show_in_live_room',
        'is_featured',
        'supports_solo',
        'supports_1v1',
        'supports_multiplayer',
        'supports_spectator',
        'supports_shared_session',
        'max_participants',
        'daily_play_limit',
        'allow_host_start',
        'allow_viewers_join',
        'allow_host_participate',
        'waiting_time_seconds',
        'session_duration_seconds',
        'reconnection_support',
        'free_play_mode',
        'disable_coin_wagering',
        'cash_prize_enabled',
        'enable_xp',
        'winner_xp',
        'participation_xp',
        'host_xp',
        'leaderboard_eligible',
        'sort_order',
        'total_plays',
        'total_bet_coins',
        'total_win_coins',
    ];

    protected $casts = [
        'rtp_percent'              => 'decimal:2',
        'min_bet_coins'            => 'integer',
        'max_bet_coins'            => 'integer',
        'is_enabled'               => 'boolean',
        'is_master_active'         => 'boolean',
        'show_in_live_room'        => 'boolean',
        'is_featured'              => 'boolean',
        'supports_solo'            => 'boolean',
        'supports_1v1'             => 'boolean',
        'supports_multiplayer'     => 'boolean',
        'supports_spectator'       => 'boolean',
        'supports_shared_session'  => 'boolean',
        'max_participants'         => 'integer',
        'daily_play_limit'         => 'integer',
        'allow_host_start'         => 'boolean',
        'allow_viewers_join'       => 'boolean',
        'allow_host_participate'   => 'boolean',
        'waiting_time_seconds'     => 'integer',
        'session_duration_seconds' => 'integer',
        'reconnection_support'     => 'boolean',
        'free_play_mode'           => 'boolean',
        'disable_coin_wagering'    => 'boolean',
        'cash_prize_enabled'       => 'boolean',
        'enable_xp'                => 'boolean',
        'winner_xp'                => 'integer',
        'participation_xp'         => 'integer',
        'host_xp'                  => 'integer',
        'leaderboard_eligible'     => 'boolean',
        'sort_order'               => 'integer',
        'total_plays'              => 'integer',
        'total_bet_coins'          => 'integer',
        'total_win_coins'          => 'integer',
        'thumbnail_updated_at'     => 'datetime',
    ];

    public function sessions(): HasMany
    {
        return $this->hasMany(PlatformGameSession::class, 'game_id');
    }

    public function getSupportedModesAttribute(): array
    {
        $modes = [];
        if ($this->supports_solo) $modes[] = 'solo';
        if ($this->supports_1v1) $modes[] = 'one_to_one';
        if ($this->supports_multiplayer) $modes[] = 'multiplayer';
        if ($this->supports_shared_session) $modes[] = 'shared_session';
        return $modes ?: ['solo'];
    }

    public function toApiPayload(): array
    {
        return [
            'id'                       => $this->id,
            'game_key'                 => $this->slug,
            'slug'                     => $this->slug,
            'name'                     => $this->name,
            'description'              => $this->description,
            'category'                 => $this->category,
            'icon_emoji'               => $this->icon_emoji ?: '🎮',
            'banner_gradient'          => $this->banner_gradient,
            'thumbnail_url'            => !empty($this->thumbnail_url)
                ? (str_starts_with($this->thumbnail_url, 'http')
                    ? $this->thumbnail_url
                    : url('/api/game-media/' . ltrim($this->thumbnail_url, '/')) . ($this->thumbnail_updated_at ? '?v=' . $this->thumbnail_updated_at->timestamp : ''))
                : null,
            'launch_url'               => $this->effective_launch_url,
            'is_master_active'         => (bool) ($this->is_master_active ?? true),
            'show_in_flutter_app'      => (bool) $this->is_enabled,
            'show_in_live_room'        => (bool) $this->show_in_live_room,
            'is_featured'              => (bool) $this->is_featured,
            'supported_modes'          => $this->supported_modes,
            'capabilities'             => [
                'solo'           => (bool) $this->supports_solo,
                'one_to_one'     => (bool) $this->supports_1v1,
                'multiplayer'    => (bool) $this->supports_multiplayer,
                'spectator'      => (bool) $this->supports_spectator,
                'shared_session' => (bool) $this->supports_shared_session,
            ],
            'live_room_settings'       => [
                'allow_host_start'         => (bool) $this->allow_host_start,
                'allow_viewers_join'       => (bool) $this->allow_viewers_join,
                'allow_host_participate'   => (bool) $this->allow_host_participate,
                'max_participants'         => (int) $this->max_participants,
                'waiting_time_seconds'     => (int) $this->waiting_time_seconds,
                'session_duration_seconds' => (int) $this->session_duration_seconds,
                'reconnection_support'     => (bool) $this->reconnection_support,
            ],
            'economy'                  => [
                'free_play_mode'        => (bool) $this->free_play_mode,
                'entry_fee_coins'       => $this->free_play_mode ? 0 : (int) $this->min_bet_coins,
                'disable_coin_wagering' => (bool) $this->disable_coin_wagering,
                'cash_prize_enabled'    => (bool) ($this->cash_prize_enabled ?? false),
                'daily_play_limit'      => (int) ($this->daily_play_limit ?? 0),
                'min_bet_coins'         => (int) $this->min_bet_coins,
                'max_bet_coins'         => (int) $this->max_bet_coins,
                'rtp_percentage'        => (float) $this->rtp_percent,
            ],
            'rewards'                  => [
                'enable_xp'            => (bool) $this->enable_xp,
                'winner_xp'            => (int) $this->winner_xp,
                'participation_xp'     => (int) $this->participation_xp,
                'host_xp'              => (int) $this->host_xp,
                'leaderboard_eligible' => (bool) $this->leaderboard_eligible,
            ],
            'total_plays'              => (int) $this->total_plays,
        ];
    }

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
            'ludo'             => '/ludo',
            'ludo-classic'     => '/ludo',
            'carrom'           => '/carrom',
            'carrom-board'     => '/carrom',
            '8-ball-pool'      => '/8ball',
            '8ball'            => '/8ball',
            'eight-ball-pool'  => '/8ball',
            'uno-4-colors'     => '/uno',
            'uno'              => '/uno',
            '4-colors'         => '/uno',
            'domino-block'     => '/domino',
            'domino'           => '/domino',
            'master-chess'     => '/chess',
            'chess'            => '/chess',
            'snakes-and-ladders' => '/snakes',
            'snakes'           => '/snakes',
            'tic-tac-toe'      => '/tictactoe',
            'tictactoe'        => '/tictactoe',
            'tailwind-racing'  => '/racing',
            'racing'           => '/racing',
        ];

        $slug = strtolower((string) $this->slug);
        return url($map[$slug] ?? ('/games/play/' . $this->slug));
    }

    public function rounds(): HasMany
    {
        return $this->hasMany(PlatformGameRound::class, 'game_key', 'slug');
    }
}
