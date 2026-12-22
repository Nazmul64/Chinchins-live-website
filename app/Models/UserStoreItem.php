<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserStoreItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'store_item_id',
        'type',
        'purchased_price',
        'expires_at',
        'is_equipped',
    ];

    protected $casts = [
        'purchased_price' => 'integer',
        'expires_at'      => 'datetime',
        'is_equipped'     => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function storeItem()
    {
        return $this->belongsTo(StoreItem::class);
    }
}
