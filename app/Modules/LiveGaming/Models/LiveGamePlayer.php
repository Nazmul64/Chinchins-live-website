<?php

namespace App\Modules\LiveGaming\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LiveGamePlayer extends Model
{
    protected $table = 'live_game_players';

    protected $fillable = [
        'session_id',
        'user_id',
        'seat_number',
        'player_role',
        'player_status',
        'player_color',
        'is_ready',
        'is_connected',
        'is_muted',
        'is_camera_enabled',
        'is_speaking',
        'score',
        'joined_at',
        'left_at',
    ];

    protected $casts = [
        'seat_number'       => 'integer',
        'is_ready'          => 'boolean',
        'is_connected'      => 'boolean',
        'is_muted'          => 'boolean',
        'is_camera_enabled' => 'boolean',
        'is_speaking'       => 'boolean',
        'score'             => 'integer',
        'joined_at'         => 'datetime',
        'left_at'           => 'datetime',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(LiveGameSession::class, 'session_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function toPlayerPayload(): array
    {
        $u = $this->user;
        $avatar = $u?->avatar_url ?? $u?->profile_photo_url ?? $u?->avatar ?? null;
        if ($avatar && !str_starts_with($avatar, 'http')) {
            $avatar = url('/' . ltrim($avatar, '/'));
        }

        return [
            'id'                => $this->id,
            'user_id'           => $this->user_id,
            'name'              => $u?->display_name ?? $u?->name ?? ('Player ' . $this->seat_number),
            'avatar'            => $avatar,
            'vip_level'         => (int) ($u?->vip_level ?? 0),
            'is_verified'       => (bool) ($u?->is_verified ?? false),
            'seat_number'       => $this->seat_number,
            'player_role'       => $this->player_role,
            'player_status'     => $this->player_status,
            'player_color'      => $this->player_color,
            'is_ready'          => $this->is_ready,
            'is_connected'      => $this->is_connected,
            'is_muted'          => $this->is_muted,
            'is_camera_enabled' => $this->is_camera_enabled,
            'is_speaking'       => $this->is_speaking,
            'score'             => $this->score,
        ];
    }
}
