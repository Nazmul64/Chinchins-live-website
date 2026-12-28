<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserBeautySetting extends Model
{
    protected $fillable = ['user_id', 'settings', 'selected_preset_id'];

    protected $casts = [
        'settings' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function preset()
    {
        return $this->belongsTo(BeautyPreset::class, 'selected_preset_id');
    }
}
