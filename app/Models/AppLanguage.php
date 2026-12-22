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

    public function getFlagIconUrlAttribute(): string
    {
        if (!empty($this->flag_icon)) {
            return CoinPackage::resolveAssetUrl($this->flag_icon);
        }

        $map = [
            'EN' => 'us',
            'BN' => 'bd',
            'HI' => 'in',
            'TA' => 'in',
            'TE' => 'in',
            'MR' => 'in',
            'AR' => 'sa',
            'TR' => 'tr',
            'ES' => 'es',
            'PT' => 'pt',
            'DE' => 'de',
            'ID' => 'id',
            'UR' => 'pk',
            'ZH' => 'cn',
            'IT' => 'it',
            'FR' => 'fr',
            'RU' => 'ru',
            'JA' => 'jp',
            'KO' => 'kr',
            'VI' => 'vn',
            'TH' => 'th',
            'MS' => 'my',
            'NE' => 'np',
        ];
        $code = strtoupper(trim((string) $this->code));
        $cc = $map[$code] ?? strtolower(substr($code, 0, 2));
        return "https://flagcdn.com/w80/{$cc}.png";
    }
}
