<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SvipLevel extends Model
{
    protected $fillable = [
        'level_number',
        'name',
        'tier_label',
        'badge_icon',
        'color_hex',
        'required_points',
        'monthly_target',
        'price_diamonds',
        'duration_days',
        'upgrade_enabled',
        'display_order',
        'status',
    ];

    protected $casts = [
        'upgrade_enabled' => 'boolean',
        'status'          => 'boolean',
    ];

    public function levelPrivileges()
    {
        return $this->hasMany(SvipLevelPrivilege::class, 'svip_level_id');
    }

    public function assets()
    {
        return $this->hasMany(SvipAsset::class, 'svip_level_id');
    }
}
