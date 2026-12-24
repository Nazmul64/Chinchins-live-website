<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaderboardTransaction extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'category',
        'source_type',
        'source_id',
        'idempotency_key',
        'score',
        'period_type',
        'meta',
        'created_at',
    ];

    protected $casts = [
        'score'      => 'float',
        'meta'       => 'array',
        'created_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
