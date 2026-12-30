<?php

namespace App\Models\EightBall;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EightBallShot extends Model
{
    public $timestamps = false;

    protected $table = 'eight_ball_shots';

    protected $fillable = [
        'match_id', 'player_slot', 'shot_number',
        'angle', 'power', 'spin_x', 'spin_y',
        'potted_balls', 'is_foul', 'foul_reason', 'created_at',
    ];

    protected $casts = [
        'match_id'     => 'integer',
        'player_slot'  => 'integer',
        'shot_number'  => 'integer',
        'angle'        => 'float',
        'power'        => 'float',
        'spin_x'       => 'float',
        'spin_y'       => 'float',
        'potted_balls' => 'array',
        'is_foul'      => 'boolean',
        'created_at'   => 'datetime',
    ];

    public function match(): BelongsTo
    {
        return $this->belongsTo(EightBallMatch::class, 'match_id');
    }
}
