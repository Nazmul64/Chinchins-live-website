<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HostCallSnapshot extends Model
{
    use HasFactory;

    protected $table = 'host_call_snapshots';

    protected $fillable = [
        'snapshot_uuid',
        'host_id',
        'user_id',
        'call_session_id',
        'conversation_id',
        'message_id',
        'media_path',
        'media_url',
        'checksum',
        'captured_at',
        'status',
    ];

    protected $casts = [
        'host_id' => 'integer',
        'user_id' => 'integer',
        'call_session_id' => 'integer',
        'conversation_id' => 'integer',
        'message_id' => 'integer',
        'captured_at' => 'datetime',
    ];

    public function host()
    {
        return $this->belongsTo(User::class, 'host_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function callSession()
    {
        return $this->belongsTo(CallSession::class, 'call_session_id');
    }
}
