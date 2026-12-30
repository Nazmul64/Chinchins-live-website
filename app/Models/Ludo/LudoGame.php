<?php

namespace App\Models\Ludo;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LudoGame extends Model
{
    protected $table = 'ludo_games';

    protected $fillable = [
        'name', 'slug', 'thumbnail', 'description',
        'min_players', 'max_players', 'status',
        'show_in_flutter_app', 'show_in_live_room', 'settings',
    ];

    protected $casts = [
        'min_players'         => 'integer',
        'max_players'         => 'integer',
        'show_in_flutter_app' => 'boolean',
        'show_in_live_room'   => 'boolean',
        'settings'            => 'array',
    ];

    public function rooms(): HasMany
    {
        return $this->hasMany(LudoRoom::class, 'game_id');
    }

    public function gameSettings(): HasMany
    {
        return $this->hasMany(LudoGameSetting::class, 'game_id');
    }

    public function resolvedRules(): array
    {
        $kv = $this->gameSettings()->pluck('setting_value', 'setting_key')->toArray();
        $json = is_array($this->settings) ? $this->settings : [];

        $bool = fn(string $k, bool $default) => array_key_exists($k, $kv)
            ? in_array((string) $kv[$k], ['1', 'true', 'yes', 'on'], true)
            : (bool) ($json[$k] ?? $default);

        $int = fn(string $k, int $default) => array_key_exists($k, $kv)
            ? (int) $kv[$k]
            : (int) ($json[$k] ?? $default);

        return [
            'min_players'           => max(2, $int('min_players', $this->min_players ?: 2)),
            'max_players'           => min(4, $int('max_players', $this->max_players ?: 4)),
            'enable_2p'             => $bool('enable_2p', true),
            'enable_3p'             => $bool('enable_3p', true),
            'enable_4p'             => $bool('enable_4p', true),
            'enable_2v2'            => $bool('enable_2v2', true),
            'extra_turn_on_6'       => $bool('extra_turn_on_6', true),
            'extra_turn_on_capture' => $bool('extra_turn_on_capture', true),
            'extra_turn_on_home'    => $bool('extra_turn_on_home', true),
            'exact_home_rule'       => $bool('exact_home_rule', true),
            'three_sixes_forfeit'   => $bool('three_sixes_forfeit', true),
            'safe_zones_enabled'    => $bool('safe_zones_enabled', true),
            'capture_enabled'       => $bool('capture_enabled', true),
            'auto_skip_enabled'     => $bool('auto_skip_enabled', true),
            'reconnect_enabled'     => $bool('reconnect_enabled', true),
            'gifts_enabled'         => $bool('gifts_enabled', true),
            'chat_enabled'          => $bool('chat_enabled', true),
            'turn_timeout_seconds'  => max(10, $int('turn_timeout_seconds', 20)),
            'disconnect_timeout_s'  => max(15, $int('disconnect_timeout_s', 60)),
            'max_idle_skips'        => max(2, $int('max_idle_skips', 3)),
            'winner_xp'             => max(0, $int('winner_xp', 100)),
            'participation_xp'      => max(0, $int('participation_xp', 25)),
        ];
    }
}
