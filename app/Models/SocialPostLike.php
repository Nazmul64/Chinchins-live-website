<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SocialPostLike extends Model
{
    protected $fillable = ['social_post_id', 'user_id', 'reaction_type'];
}
