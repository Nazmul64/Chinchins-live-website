<?php

namespace App\Models\Ludo;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LudoPlayer extends Model
{
    protected $table = 'ludo_players';

    protected $fillable = [
        'room_id', 'user_id', 'player_color', 'player_order',
        'is_ready', 'player_status', 'connection_status',
        'joined_at', 'finished_at',
    ];

    protected $casts = [
        'room_id'      => 'integer',
        'user_id'      => 'integer',
        'player_order' => 'integer',
        'is_ready'     => 'boolean',
        'joined_at'    => 'datetime',
        'finished_at'  => 'datetime',
    ];

    public function room(): BelongsTo
    {
        return $this->belongsTo(LudoRoom::class, 'room_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function tokens(): HasMany
    {
        return $this->hasMany(LudoToken::class, 'player_id')->orderBy('token_number');
    }
}
