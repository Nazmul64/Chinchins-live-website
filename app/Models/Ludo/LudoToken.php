<?php

namespace App\Models\Ludo;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LudoToken extends Model
{
    protected $table = 'ludo_tokens';

    protected $fillable = [
        'match_id', 'player_id', 'token_number',
        'current_position', 'token_status', 'finished_at',
    ];

    protected $casts = [
        'match_id'         => 'integer',
        'player_id'        => 'integer',
        'token_number'     => 'integer',
        'current_position' => 'integer',
        'finished_at'      => 'datetime',
    ];

    public function match(): BelongsTo
    {
        return $this->belongsTo(LudoMatch::class, 'match_id');
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(LudoPlayer::class, 'player_id');
    }
}
