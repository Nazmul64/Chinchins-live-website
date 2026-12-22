<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SocialPostComment extends Model
{
    use HasFactory;

    protected $fillable = ['social_post_id', 'user_id', 'comment', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function post()
    {
        return $this->belongsTo(SocialPost::class, 'social_post_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
