<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgencyApplication extends Model
{
    use HasFactory;

    protected $table = 'agency_applications';

    protected $fillable = [
        'user_id',
        'agency_name',
        'email',
        'phone',
        'country',
        'address',
        'description',
        'documents',
        'application_data',
        'status',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
    ];

    protected $casts = [
        'documents'        => 'array',
        'application_data' => 'array',
        'reviewed_at'      => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
