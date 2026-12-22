<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    /**
     * Get a setting value by key (safe bridge for imported F:\game modules).
     */
    public static function getVal($key, $default = null)
    {
        try {
            if (Schema::hasTable('settings')) {
                $setting = self::where('key', $key)->first();
                if ($setting) return $setting->value;
            }
            if (Schema::hasTable('app_settings')) {
                $val = \Illuminate\Support\Facades\DB::table('app_settings')->where('key', $key)->value('value');
                if ($val !== null) return $val;
            }
        } catch (\Throwable $e) {}
        return $default;
    }

    /**
     * Set a setting value by key.
     */
    public static function setVal($key, $value)
    {
        if (Schema::hasTable('settings')) {
            return self::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        return null;
    }
}
