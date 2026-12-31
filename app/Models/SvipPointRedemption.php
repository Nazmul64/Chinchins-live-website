<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SvipPointRedemption extends Model
{
    protected $fillable = [
        'user_id',
        'shop_item_id',
        'item_title',
        'category',
        'media_url',
        'media_type',
        'points_spent',
        'redemption_month',
        'status',
        'is_equipped',
        'gifted_from_user_id',
        'gifted_to_user_id',
        'admin_note',
        'fulfilled_at',
    ];

    protected $casts = [
        'points_spent' => 'integer',
        'is_equipped'  => 'boolean',
        'fulfilled_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function shopItem()
    {
        return $this->belongsTo(SvipShopItem::class, 'shop_item_id');
    }
}
