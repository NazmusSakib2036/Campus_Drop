<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailVerificationCode extends Model
{
    public const MAX_ATTEMPTS = 5;
    public const EXPIRY_MINUTES = 10;
    public const RESEND_COOLDOWN_SECONDS = 60;

    protected $fillable = [
        'user_id',
        'code_hash',
        'expires_at',
        'attempts',
        'last_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'last_sent_at' => 'datetime',
            'attempts' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function hasExhaustedAttempts(): bool
    {
        return $this->attempts >= self::MAX_ATTEMPTS;
    }

    public function remainingCooldownSeconds(): int
    {
        if (!$this->last_sent_at) {
            return 0;
        }

        $elapsed = (int) $this->last_sent_at->diffInSeconds(now(), false);
        return max(0, self::RESEND_COOLDOWN_SECONDS - $elapsed);
    }
}
