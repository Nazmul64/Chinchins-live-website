<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HostAgencyAgreementAcceptance extends Model
{
    use HasFactory;

    protected $table = 'host_agency_agreement_acceptances';

    protected $fillable = [
        'agreement_id',
        'owner_type',
        'owner_id',
        'user_id',
        'version',
        'accepted_at',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'accepted_at' => 'datetime',
    ];

    public function agreement(): BelongsTo
    {
        return $this->belongsTo(HostAgencyAgreement::class, 'agreement_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
