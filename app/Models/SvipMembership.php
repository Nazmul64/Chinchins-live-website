<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SvipMembership extends Model
{
    protected $fillable = [
        'user_id',
        'package_id',
        'svip_level',
        'svip_points_awarded',
        'start_at',
        'expire_at',
        'membership_status',
    ];

    protected $casts = [
        'start_at'  => 'datetime',
        'expire_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function package()
    {
        return $this->belongsTo(SvipPackage::class, 'package_id');
    }

    public function getIsActiveAttribute(): bool
    {
        return $this->membership_status === 'active' && $this->expire_at && $this->expire_at->isFuture();
    }
}
