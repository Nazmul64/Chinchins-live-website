<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SvipSetting extends Model
{
    protected $fillable = ['key', 'value', 'description'];

    public static function getVal(string $key, $default = null)
    {
        $row = static::where('key', $key)->first();
        return $row ? $row->value : $default;
    }

    public static function setVal(string $key, $value, ?string $description = null): void
    {
        static::updateOrCreate(
            ['key' => $key],
            array_filter(['value' => (string) $value, 'description' => $description], fn ($v) => $v !== null)
        );
    }
}
