<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SvipMembershipLog extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'actor_id', 'event', 'details', 'created_at'];

    protected $casts = [
        'details'    => 'array',
        'created_at' => 'datetime',
    ];
}
