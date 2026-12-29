<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PasswordResetOtp extends Model
{
    protected $fillable = [
        'user_id',
        'email',
        'otp_hash',
        'expires_at',
        'attempts',
        'used_at',
        'last_sent_at',
        'request_ip',
        'user_agent',
    ];

    protected $hidden = [
        'otp_hash',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
            'last_sent_at' => 'datetime',
            'attempts' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isUsed(): bool
    {
        return $this->used_at !== null;
    }

    public function isExpired(): bool
    {
        return $this->expires_at === null || $this->expires_at->isPast();
    }

    public function hasExhaustedAttempts(int $maxAttempts = 5): bool
    {
        return $this->attempts >= max(1, $maxAttempts);
    }

    public function remainingCooldownSeconds(int $cooldownSeconds = 60): int
    {
        if (!$this->last_sent_at) {
            return 0;
        }
        $elapsed = (int) now()->diffInSeconds($this->last_sent_at, true);
        return max(0, $cooldownSeconds - $elapsed);
    }
}
