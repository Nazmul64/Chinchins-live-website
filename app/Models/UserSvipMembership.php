<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserSvipMembership extends Model
{
    protected $fillable = ['user_id', 'svip_level_id', 'current_status', 'activated_at', 'expires_at', 'renewed_at'];

    protected $casts = [
        'activated_at' => 'datetime',
        'expires_at'   => 'datetime',
        'renewed_at'   => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function level()
    {
        return $this->belongsTo(SvipLevel::class, 'svip_level_id');
    }

    public function getIsActiveAttribute(): bool
    {
        return $this->current_status === 'active' && (!$this->expires_at || $this->expires_at->isFuture());
    }
}
