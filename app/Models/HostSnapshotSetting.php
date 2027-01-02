<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HostSnapshotSetting extends Model
{
    use HasFactory;

    protected $table = 'host_snapshot_settings';

    protected $fillable = [
        'host_id',
        'enabled',
        'host_calling_enabled',
        'random_calling_enabled',
        'direct_calling_enabled',
        'promotional_eligible',
        'promotional_compensation_eligible',
        'capture_mode',
        'frequency_limit',
        'interval_seconds',
        'host_consent_accepted',
    ];

    protected $casts = [
        'host_id' => 'integer',
        'enabled' => 'boolean',
        'host_calling_enabled' => 'boolean',
        'random_calling_enabled' => 'boolean',
        'direct_calling_enabled' => 'boolean',
        'promotional_eligible' => 'boolean',
        'promotional_compensation_eligible' => 'boolean',
        'frequency_limit' => 'integer',
        'interval_seconds' => 'integer',
        'host_consent_accepted' => 'boolean',
    ];

    public function host()
    {
        return $this->belongsTo(User::class, 'host_id');
    }

    public static function forHost(int $hostId): self
    {
        return static::firstOrCreate(
            ['host_id' => $hostId],
            [
                'enabled' => false,
                'host_calling_enabled' => true,
                'random_calling_enabled' => true,
                'direct_calling_enabled' => true,
                'promotional_eligible' => true,
                'promotional_compensation_eligible' => true,
                'capture_mode' => 'manual',
                'frequency_limit' => 3,
                'interval_seconds' => 20,
                'host_consent_accepted' => false,
            ]
        );
    }
}
