<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HelpTicket extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'description',
        'contact',
        'attachment_url',
        'status',
        'solved_at',
    ];

    protected $casts = [
        'solved_at' => 'datetime',
    ];

    protected $appends = ['full_attachment_url'];

    public function getFullAttachmentUrlAttribute(): ?string
    {
        return $this->attachment_url ? CoinPackage::resolveAssetUrl($this->attachment_url) : null;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
