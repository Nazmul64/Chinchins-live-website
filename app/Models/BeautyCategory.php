<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BeautyCategory extends Model
{
    protected $fillable = ['name', 'slug', 'icon', 'sort_order', 'status'];

    protected $casts = [
        'status'     => 'boolean',
        'sort_order' => 'integer',
    ];

    public function effects()
    {
        return $this->hasMany(BeautyEffect::class, 'category_id')->orderBy('sort_order');
    }
}
