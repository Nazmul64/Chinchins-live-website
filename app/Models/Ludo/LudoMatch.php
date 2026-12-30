<?php

namespace App\Models\Ludo;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LudoMatch extends Model
{
    protected $table = 'ludo_matches';

    protected $fillable = [
        'room_id', 'match_number', 'game_code', 'game_mode',
        'current_turn_player_id', 'current_turn_number', 'state_version',
        'turn_started_at', 'turn_expires_at',
        'last_dice_value', 'awaiting_move',
        'consecutive_sixes', 'last_idempotency_key',
        'match_status', 'winner_id', 'winning_team', 'total_gifts_coins',
        'started_at', 'finished_at',
    ];

    protected $casts = [
        'room_id'                => 'integer',
        'match_number'           => 'integer',
        'current_turn_player_id' => 'integer',
        'current_turn_number'    => 'integer',
        'state_version'          => 'integer',
        'turn_started_at'        => 'datetime',
        'turn_expires_at'        => 'datetime',
        'last_dice_value'        => 'integer',
        'awaiting_move'          => 'boolean',
        'consecutive_sixes'      => 'integer',
        'winner_id'              => 'integer',
        'winning_team'           => 'integer',
        'total_gifts_coins'      => 'integer',
        'started_at'             => 'datetime',
        'finished_at'            => 'datetime',
    ];

    public function room(): BelongsTo
    {
        return $this->belongsTo(LudoRoom::class, 'room_id');
    }

    public function currentTurnPlayer(): BelongsTo
    {
        return $this->belongsTo(LudoPlayer::class, 'current_turn_player_id');
    }

    public function winner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'winner_id');
    }

    public function tokens(): HasMany
    {
        return $this->hasMany(LudoToken::class, 'match_id')->orderBy('player_id')->orderBy('token_number');
    }

    public function moves(): HasMany
    {
        return $this->hasMany(LudoMove::class, 'match_id')->orderByDesc('id');
    }

    public function results(): HasMany
    {
        return $this->hasMany(LudoGameResult::class, 'match_id')->orderBy('final_rank');
    }
}
