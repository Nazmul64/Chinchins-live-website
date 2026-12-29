<?php

namespace App\Models\Ludo;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LudoGameSetting extends Model
{
    protected $table = 'ludo_game_settings';
    public $timestamps = false;

    protected $fillable = ['game_id', 'setting_key', 'setting_value', 'updated_at'];

    protected $casts = [
        'game_id'    => 'integer',
        'updated_at' => 'datetime',
    ];

    public function game(): BelongsTo
    {
        return $this->belongsTo(LudoGame::class, 'game_id');
    }
}
