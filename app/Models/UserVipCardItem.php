<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserVipCardItem extends Model
{
    protected $fillable = [
        'user_id',
        'from_user_id',
        'vip_card_id',
        'item_type',
        'title',
        'tag',
        'media_url',
        'media_type',
        'is_equipped',
        'expires_at',
    ];

    protected $casts = [
        'is_equipped' => 'boolean',
        'expires_at'  => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    public function card()
    {
        return $this->belongsTo(VipPrivilegeCard::class, 'vip_card_id');
    }
}
