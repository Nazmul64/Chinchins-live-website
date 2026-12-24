<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SvipUpgradeHistory extends Model
{
    public $timestamps = false;

    protected $table = 'svip_upgrade_history';

    protected $fillable = [
        'user_id',
        'from_level',
        'to_level',
        'points_used',
        'diamonds_spent',
        'action_type',
        'created_at',
    ];

    protected $casts = [
        'diamonds_spent' => 'float',
        'created_at'     => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
