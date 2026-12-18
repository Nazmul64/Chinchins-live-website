<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SafetyReport extends Model
{
    protected $table = 'safety_reports';

    protected $fillable = [
        'reporter_user_id',
        'reported_user_id',
        'target_type',
        'target_id',
        'reason',
        'description',
        'status',
        'admin_note',
    ];

    protected $casts = [
        'reporter_user_id' => 'integer',
        'reported_user_id' => 'integer',
        'target_id' => 'integer',
    ];

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_user_id');
    }

    public function reportedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_user_id');
    }
}
