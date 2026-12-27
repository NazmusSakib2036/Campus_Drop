<?php

namespace App\Services;

use App\Mail\EmailVerificationCodeMail;
use App\Models\EmailVerificationCode;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class EmailVerificationService
{
    /**
     * Generate a 6-digit OTP, store its hash, and email it via configured mailer.
     * Returns ['sent' => bool, 'cooldown' => int, 'message' => string].
     */
    public function sendCode(User $user, bool $enforceCooldown = true): array
    {
        $existing = $user->emailVerificationCode;

        if ($enforceCooldown && $existing) {
            $wait = $existing->remainingCooldownSeconds();
            if ($wait > 0) {
                ActivityLogger::log('otp', 'otp.cooldown_blocked', "OTP resend blocked by cooldown ({$wait}s left) for {$user->email}.", 'warning', $user->id, ['cooldown' => $wait]);
                return [
                    'sent' => false,
                    'cooldown' => $wait,
                    'message' => "Please wait {$wait} seconds before requesting a new code.",
                ];
            }
        }

        $plainCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        EmailVerificationCode::updateOrCreate(
            ['user_id' => $user->id],
            [
                'code_hash' => Hash::make($plainCode),
                'expires_at' => now()->addMinutes(EmailVerificationCode::EXPIRY_MINUTES),
                'attempts' => 0,
                'last_sent_at' => now(),
            ]
        );

        $user->unsetRelation('emailVerificationCode');

        Mail::to($user->email)->send(
            new EmailVerificationCodeMail($user, $plainCode, EmailVerificationCode::EXPIRY_MINUTES)
        );

        ActivityLogger::log('otp', 'otp.sent', "6-digit OTP emailed to {$user->email}.", 'info', $user->id, ['expires_minutes' => EmailVerificationCode::EXPIRY_MINUTES]);

        return [
            'sent' => true,
            'cooldown' => EmailVerificationCode::RESEND_COOLDOWN_SECONDS,
            'message' => 'A 6-digit verification code has been sent to ' . $user->email . '.',
        ];
    }

    /**
     * Verify submitted 6-digit code against hashed record.
     * Returns ['ok' => bool, 'message' => string].
     */
    public function verifyCode(User $user, string $inputCode): array
    {
        $record = EmailVerificationCode::where('user_id', $user->id)->first();

        if (!$record) {
            return [
                'ok' => false,
                'message' => 'No active verification code found. Please request a new code.',
            ];
        }

        if ($record->isExpired()) {
            $record->delete();
            ActivityLogger::log('otp', 'otp.expired', "Expired OTP rejected for {$user->email}.", 'warning', $user->id);
            return [
                'ok' => false,
                'message' => 'This verification code has expired. Please request a new code.',
            ];
        }

        if ($record->hasExhaustedAttempts()) {
            $record->delete();
            ActivityLogger::log('otp', 'otp.max_attempts', "OTP invalidated after max attempts for {$user->email}.", 'danger', $user->id);
            return [
                'ok' => false,
                'message' => 'Maximum verification attempts exceeded. Please request a new code.',
            ];
        }

        if (!Hash::check(trim($inputCode), $record->code_hash)) {
            $record->increment('attempts');
            $remaining = max(0, EmailVerificationCode::MAX_ATTEMPTS - $record->attempts);

            if ($remaining === 0) {
                $record->delete();
                ActivityLogger::log('otp', 'otp.max_attempts', "OTP failed 5/5 attempts and was deleted for {$user->email}.", 'danger', $user->id);
                return [
                    'ok' => false,
                    'message' => 'Incorrect code. Maximum attempts reached—please request a new code.',
                ];
            }

            ActivityLogger::log('otp', 'otp.failed', "Incorrect OTP entered for {$user->email} ({$remaining} left).", 'warning', $user->id, ['attempts' => $record->attempts]);
            return [
                'ok' => false,
                'message' => "Incorrect verification code. {$remaining} attempt(s) remaining.",
            ];
        }

        $user->forceFill(['email_verified_at' => now()])->save();
        $record->delete();
        ActivityLogger::log('otp', 'otp.verified', "Email verified via 6-digit OTP for {$user->email}.", 'success', $user->id);

        return [
            'ok' => true,
            'message' => 'Your email has been verified successfully!',
        ];
    }
}
