<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SvipLevelPrivilege extends Model
{
    protected $fillable = ['svip_level_id', 'privilege_id', 'is_enabled', 'privilege_value', 'configuration'];

    protected $casts = [
        'is_enabled'    => 'boolean',
        'configuration' => 'array',
    ];

    public function privilege()
    {
        return $this->belongsTo(SvipPrivilege::class, 'privilege_id');
    }

    public function level()
    {
        return $this->belongsTo(SvipLevel::class, 'svip_level_id');
    }
}
