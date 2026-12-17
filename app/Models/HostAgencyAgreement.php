<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HostAgencyAgreement extends Model
{
    use HasFactory;

    protected $table = 'host_agency_agreements';

    protected $fillable = [
        'agreement_type',
        'title',
        'version',
        'content',
        'commission_summary',
        'min_live_hours',
        'monthly_target',
        'is_active',
        'effective_from',
        'expires_at',
    ];

    protected $casts = [
        'min_live_hours' => 'decimal:2',
        'monthly_target' => 'integer',
        'is_active'      => 'boolean',
        'effective_from' => 'datetime',
        'expires_at'     => 'datetime',
    ];

    public function acceptances(): HasMany
    {
        return $this->hasMany(HostAgencyAgreementAcceptance::class, 'agreement_id');
    }
}
