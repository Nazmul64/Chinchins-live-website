<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AppLanguage extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'localized_title', 'code', 'flag_icon', 'is_active', 'is_default', 'sort_order'];

    protected $casts = [
        'is_active'  => 'boolean',
        'is_default' => 'boolean',
        'sort_order' => 'integer',
    ];

    protected $appends = ['flag_icon_url'];

    public function getFlagIconUrlAttribute(): ?string
    {
        return $this->flag_icon ? CoinPackage::resolveAssetUrl($this->flag_icon) : null;
    }
}
