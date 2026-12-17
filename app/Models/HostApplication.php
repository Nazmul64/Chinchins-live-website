<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HostApplication extends Model
{
    use HasFactory;

    protected $table = 'host_applications';

    protected $fillable = [
        'user_id',
        'host_type',
        'agency_id',
        'submitted_by_user_id',
        'recruitment_source',
        'full_name',
        'email',
        'phone',
        'country',
        'gender',
        'date_of_birth',
        'id_document',
        'social_links',
        'application_note',
        'application_data',
        'status',
        'agency_approved_by',
        'agency_approved_at',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
    ];

    protected $casts = [
        'date_of_birth'      => 'date',
        'social_links'       => 'array',
        'application_data'   => 'array',
        'agency_approved_at' => 'datetime',
        'reviewed_at'        => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by_user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
