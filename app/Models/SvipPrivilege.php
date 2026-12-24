<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SvipPrivilege extends Model
{
    protected $fillable = ['code', 'name', 'subtitle', 'category', 'icon', 'sort_order', 'status'];

    protected $casts = ['status' => 'boolean'];
}
