<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GameAuditLog extends Model
{
    protected $table = 'game_audit_logs';

    protected $fillable = [
        'reference_id',
        'user_id',
        'game_id',
        'session_id',
        'action',
        'xp_delta',
        'ip_address',
        'meta',
    ];

    protected $casts = [
        'xp_delta' => 'integer',
        'meta'     => 'array',
    ];
}
