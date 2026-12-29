<?php

namespace App\Models\Ludo;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LudoMove extends Model
{
    protected $table = 'ludo_moves';
    public $timestamps = false;

    protected $fillable = [
        'match_id', 'player_id', 'token_id', 'turn_number',
        'dice_value', 'from_position', 'to_position',
        'move_type', 'event_id', 'created_at',
    ];

    protected $casts = [
        'match_id'      => 'integer',
        'player_id'     => 'integer',
        'token_id'      => 'integer',
        'turn_number'   => 'integer',
        'dice_value'    => 'integer',
        'from_position' => 'integer',
        'to_position'   => 'integer',
        'created_at'    => 'datetime',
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
