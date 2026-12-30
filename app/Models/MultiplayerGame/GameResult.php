<?php

namespace App\Models\MultiplayerGame;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GameResult extends Model
{
    protected $table = 'game_results';
    public $timestamps = false;
    protected $fillable = ['session_id', 'player_id', 'user_id', 'team_id', 'final_rank', 'final_score', 'match_duration_seconds', 'result_status', 'created_at'];
    protected $casts = ['created_at' => 'datetime'];

    public function user(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
}
