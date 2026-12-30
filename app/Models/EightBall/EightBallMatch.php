<?php

namespace App\Models\EightBall;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EightBallMatch extends Model
{
    protected $table = 'eight_ball_matches';

    protected $fillable = [
        'match_code', 'mode', 'live_room_id',
        'player1_id', 'player2_id',
        'player1_name', 'player2_name', 'player1_avatar', 'player2_avatar',
        'player1_group', 'player2_group',
        'table_theme', 'view_mode',
        'winner_slot', 'winner_user_id',
        'total_shots', 'potted_solids', 'potted_stripes', 'fouls_count', 'duration_seconds',
        'status', 'started_at', 'finished_at',
    ];

    protected $casts = [
        'player1_id'       => 'integer',
        'player2_id'       => 'integer',
        'winner_slot'      => 'integer',
        'winner_user_id'   => 'integer',
        'total_shots'      => 'integer',
        'potted_solids'    => 'integer',
        'potted_stripes'   => 'integer',
        'fouls_count'      => 'integer',
        'duration_seconds' => 'integer',
        'started_at'       => 'datetime',
        'finished_at'      => 'datetime',
    ];

    public function player1(): BelongsTo
    {
        return $this->belongsTo(User::class, 'player1_id');
    }

    public function player2(): BelongsTo
    {
        return $this->belongsTo(User::class, 'player2_id');
    }

    public function shots(): HasMany
    {
        return $this->hasMany(EightBallShot::class, 'match_id')->orderBy('shot_number');
    }
}
