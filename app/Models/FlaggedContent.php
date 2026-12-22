<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FlaggedContent extends Model
{
    use HasFactory;

    protected $fillable = [
        'flag_code',
        'user_id',
        'reporter_id',
        'content_type',
        'content_id',
        'content_preview',
        'ai_detection_details',
        'confidence_score',
        'status',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $casts = [
        'confidence_score' => 'decimal:2',
        'reviewed_at'      => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reporter()
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }
}
