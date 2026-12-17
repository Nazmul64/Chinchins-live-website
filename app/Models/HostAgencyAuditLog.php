<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class HostAgencyAuditLog extends Model
{
    use HasFactory;

    protected $table = 'host_agency_audit_logs';

    protected $fillable = [
        'actor_user_id',
        'category',
        'severity',
        'action',
        'target_type',
        'target_id',
        'description',
        'old_values',
        'new_values',
        'ip_address',
        'device_info',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    public static function log(
        string $category,
        string $action,
        string $description,
        ?string $targetType = null,
        ?int $targetId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        string $severity = 'info',
        ?int $actorUserId = null
    ): ?self {
        try {
            return static::create([
                'actor_user_id' => $actorUserId ?? Auth::id(),
                'category'      => $category,
                'severity'      => $severity,
                'action'        => $action,
                'target_type'   => $targetType,
                'target_id'     => $targetId,
                'description'   => $description,
                'old_values'    => $oldValues,
                'new_values'    => $newValues,
                'ip_address'    => Request::ip() ?? '127.0.0.1',
                'device_info'   => substr((string) (Request::userAgent() ?? 'CLI'), 0, 250),
            ]);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
