<?php

namespace App\Models\Ludo;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LudoGameResult extends Model
{
    protected $table = 'ludo_game_results';
    public $timestamps = false;

    protected $fillable = [
        'match_id', 'player_id', 'user_id', 'final_rank',
        'total_moves', 'captured_tokens', 'match_duration',
        'xp_awarded', 'result_status', 'created_at',
    ];

    protected $casts = [
        'match_id'        => 'integer',
        'player_id'       => 'integer',
        'user_id'         => 'integer',
        'final_rank'      => 'integer',
        'total_moves'     => 'integer',
        'captured_tokens' => 'integer',
        'match_duration'  => 'integer',
        'xp_awarded'      => 'integer',
        'created_at'      => 'datetime',
    ];

    public function match(): BelongsTo
    {
        return $this->belongsTo(LudoMatch::class, 'match_id');
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(LudoPlayer::class, 'player_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
