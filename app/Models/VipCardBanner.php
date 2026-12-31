<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VipCardBanner extends Model
{
    protected $fillable = ['vip_card_id', 'media_url', 'media_type', 'sort_order', 'status'];

    protected $casts = [
        'vip_card_id' => 'integer',
        'sort_order'  => 'integer',
        'status'      => 'boolean',
    ];

    public function card()
    {
        return $this->belongsTo(VipPrivilegeCard::class, 'vip_card_id');
    }
}
