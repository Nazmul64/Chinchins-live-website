<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BeautyEffectAccess extends Model
{
    protected $table = 'beauty_effect_access';

    protected $fillable = ['user_id', 'effect_id', 'access_type', 'expires_at'];

    protected $casts = [
        'expires_at' => 'datetime',
    ];

    public function effect()
    {
        return $this->belongsTo(BeautyEffect::class, 'effect_id');
    }
}
