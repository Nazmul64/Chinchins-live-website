<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SvipShopItem extends Model
{
    protected $fillable = [
        'title',
        'subtitle',
        'category',
        'media_url',
        'media_type',
        'points_cost',
        'min_svip_level',
        'delivery_type',
        'stock',
        'sort_order',
        'status',
    ];

    protected $casts = [
        'points_cost'    => 'integer',
        'min_svip_level' => 'integer',
        'stock'          => 'integer',
        'sort_order'     => 'integer',
        'status'         => 'boolean',
    ];

    public function redemptions()
    {
        return $this->hasMany(SvipPointRedemption::class, 'shop_item_id');
    }
}
