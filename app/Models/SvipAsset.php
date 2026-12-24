<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SvipAsset extends Model
{
    protected $fillable = ['svip_level_id', 'asset_type', 'title', 'asset_url', 'status'];

    protected $casts = ['status' => 'boolean'];
}
