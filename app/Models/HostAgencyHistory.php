<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HostAgencyHistory extends Model
{
    use HasFactory;

    protected $table = 'host_agency_histories';

    protected $fillable = [
        'host_id',
        'previous_host_type',
        'new_host_type',
        'previous_agency_id',
        'new_agency_id',
        'requested_by_user_id',
        'request_type',
        'transfer_status',
        'agency_accepted_by',
        'agency_accepted_at',
        'approved_by',
        'approved_at',
        'effective_at',
        'reason',
        'rejection_reason',
    ];

    protected $casts = [
        'agency_accepted_at' => 'datetime',
        'approved_at'        => 'datetime',
        'effective_at'       => 'datetime',
    ];

    public function host(): BelongsTo
    {
        return $this->belongsTo(Host::class);
    }

    public function previousAgency(): BelongsTo
    {
        return $this->belongsTo(Agency::class, 'previous_agency_id');
    }

    public function newAgency(): BelongsTo
    {
        return $this->belongsTo(Agency::class, 'new_agency_id');
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_user_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
