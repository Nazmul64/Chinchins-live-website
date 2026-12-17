<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class HostEarning extends Model
{
    use HasFactory;

    protected $table = 'host_earnings';

    protected $fillable = [
        'earning_reference',
        'host_id',
        'user_id',
        'host_type_snapshot',
        'agency_id_snapshot',
        'commission_config_id',
        'source_type',
        'source_id',
        'gross_coins',
        'distributable_amount',
        'host_percentage_snapshot',
        'agency_percentage_snapshot',
        'platform_percentage_snapshot',
        'host_amount',
        'agency_amount',
        'platform_amount',
        'currency',
        'status',
        'meta',
    ];

    protected $casts = [
        'gross_coins'                  => 'integer',
        'distributable_amount'         => 'decimal:4',
        'host_percentage_snapshot'     => 'decimal:2',
        'agency_percentage_snapshot'   => 'decimal:2',
        'platform_percentage_snapshot' => 'decimal:2',
        'host_amount'                  => 'decimal:4',
        'agency_amount'                => 'decimal:4',
        'platform_amount'              => 'decimal:4',
        'meta'                         => 'array',
    ];

    public function host(): BelongsTo
    {
        return $this->belongsTo(Host::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class, 'agency_id_snapshot');
    }

    public function agencyEarning(): HasOne
    {
        return $this->hasOne(AgencyEarning::class, 'host_earning_id');
    }
}
