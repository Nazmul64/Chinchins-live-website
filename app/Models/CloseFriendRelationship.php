<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CloseFriendRelationship extends Model
{
    protected $fillable = [
        'host_user_id',
        'friend_user_id',
        'relationship_goal_id',
        'relationship_type',
        'gift_name',
        'coins_spent',
        'slot_index',
        'status',
    ];

    protected $casts = [
        'coins_spent' => 'integer',
        'slot_index'  => 'integer',
    ];

    public function host()
    {
        return $this->belongsTo(User::class, 'host_user_id');
    }

    public function friend()
    {
        return $this->belongsTo(User::class, 'friend_user_id');
    }

    public function goal()
    {
        return $this->belongsTo(RelationshipGoal::class, 'relationship_goal_id');
    }
}
