<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RelationshipGoal extends Model
{
    use HasFactory;

    protected $fillable = [
        'icon',
        'title',
        'description',
        'coin_cost',
        'gift_name',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'coin_cost'  => 'integer',
        'sort_order' => 'integer',
        'is_active'  => 'boolean',
    ];

    public function users()
    {
        return $this->hasMany(User::class, 'relationship_goal_id');
    }
}
