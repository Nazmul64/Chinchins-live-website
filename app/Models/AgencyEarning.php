<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgencyEarning extends Model
{
    use HasFactory;

    protected $table = 'agency_earnings';

    protected $fillable = [
        'agency_id',
        'host_id',
        'host_earning_id',
        'gross_coins',
        'commission_percentage',
        'commission_amount',
        'currency',
        'status',
    ];

    protected $casts = [
        'gross_coins'           => 'integer',
        'commission_percentage' => 'decimal:2',
        'commission_amount'     => 'decimal:4',
    ];

    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(Host::class);
    }

    public function hostEarning(): BelongsTo
    {
        return $this->belongsTo(HostEarning::class);
    }
}
