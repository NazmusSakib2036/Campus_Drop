<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserLoginDevice extends Model
{
    protected $fillable = [
        'user_id',
        'fingerprint',
        'ip_address',
        'device_summary',
        'location',
        'first_seen_at',
        'last_seen_at',
        'included_in_daily_summary',
    ];

    protected function casts(): array
    {
        return [
            'first_seen_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'included_in_daily_summary' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
