<?php

namespace App\Services;

use App\Jobs\SendPasswordResetOtpJob;
use App\Models\EmailEventRule;
use App\Models\EmailLog;
use App\Models\EmailSetting;
use App\Models\PasswordResetOtp;
use App\Models\User;
use App\Services\Email\DeviceAndLocationService;
use App\Services\Email\EmailNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PasswordResetOtpService
{
    public const SESSION_PENDING_EMAIL = 'password_reset_pending_email';
    public const SESSION_VERIFIED_KEY = 'password_reset_verified';
    public const VERIFIED_SESSION_TTL_MINUTES = 10;
    public const IP_MAX_ATTEMPTS_PER_HOUR = 20;

    public function __construct(
        private EmailNotificationService $emailService,
        private DeviceAndLocationService $deviceService,
    ) {
    }

    public function settings(): EmailSetting
    {
        return EmailSetting::current();
    }

    public function expiryMinutes(): int
    {
        return max(1, (int) ($this->settings()->reset_otp_expiry_minutes ?: 5));
    }

    public function resendDelaySeconds(): int
    {
        return max(10, (int) ($this->settings()->reset_otp_resend_delay_seconds ?: 60));
    }

    public function maxAttempts(): int
    {
        return max(1, (int) ($this->settings()->reset_otp_max_attempts ?: 5));
    }

    public function maxRequestsPerHour(): int
    {
        return max(1, (int) ($this->settings()->reset_otp_max_requests_per_hour ?: 3));
    }

    public function captchaThreshold(): int
    {
        return max(1, (int) ($this->settings()->reset_otp_captcha_threshold ?: 2));
    }

    public function requiresCaptcha(?string $ip, ?string $email = null): bool
    {
        $ipKey = 'pw_reset:captcha_ip:' . trim((string) $ip);
        if (RateLimiter::attempts($ipKey) >= $this->captchaThreshold()) {
            return true;
        }
        if ($email) {
            $emailKey = 'pw_reset:captcha_email:' . strtolower(trim($email));
            if (RateLimiter::attempts($emailKey) >= $this->captchaThreshold()) {
                return true;
            }
        }
        return false;
    }

    public function recordAttemptForCaptcha(?string $ip, ?string $email = null): void
    {
        RateLimiter::hit('pw_reset:captcha_ip:' . trim((string) $ip), 3600);
        if ($email) {
            RateLimiter::hit('pw_reset:captcha_email:' . strtolower(trim($email)), 3600);
        }
    }

    /**
     * Send or resend a 6-digit password reset OTP.
     * Returns ['ok' => bool, 'error_field' => string, 'message' => string, 'cooldown' => int].
     */
    public function sendOtp(string $rawEmail, Request $request, bool $enforceCooldown = false): array
    {
        $email = strtolower(trim($rawEmail));
        $ip = (string) ($request->ip() ?? 'unknown');

        // 1. IP-based rate limit against email enumeration / flooding
        $ipLimitKey = "pw_reset:ip:{$ip}";
        if (RateLimiter::tooManyAttempts($ipLimitKey, self::IP_MAX_ATTEMPTS_PER_HOUR)) {
            $wait = RateLimiter::availableIn($ipLimitKey);
            $this->recordAttemptForCaptcha($ip, $email);
            return [
                'ok' => false,
                'error_field' => 'email',
                'cooldown' => $wait,
                'message' => "Too many password reset requests from your network. Please try again in {$wait} seconds.",
            ];
        }

        // 2. Email-based hourly request limit (default max 3/hour)
        $emailLimitKey = "pw_reset:email:{$email}";
        if (RateLimiter::tooManyAttempts($emailLimitKey, $this->maxRequestsPerHour())) {
            $wait = RateLimiter::availableIn($emailLimitKey);
            $mins = max(1, (int) ceil($wait / 60));
            $this->recordAttemptForCaptcha($ip, $email);
            return [
                'ok' => false,
                'error_field' => 'email',
                'cooldown' => $wait,
                'message' => "Maximum OTP requests ({$this->maxRequestsPerHour()}/hour) reached for this email. Please try again in {$mins} minute(s).",
            ];
        }

        RateLimiter::hit($ipLimitKey, 3600);
        $this->recordAttemptForCaptcha($ip, $email);

        // 3. Look up user in existing users table
        $user = User::where('email', $email)->first();
        if (!$user) {
            ActivityLogger::log('auth', 'password_reset.unregistered_email', "Password reset requested for unregistered email: {$email}.", 'warning', null, ['ip' => $ip]);
            return [
                'ok' => false,
                'error_field' => 'email',
                'cooldown' => 0,
                'message' => 'This email is not registered.',
            ];
        }

        // 4. Enforce resend cooldown (60s default)
        $latestActive = PasswordResetOtp::where('email', $email)
            ->whereNull('used_at')
            ->latest('id')
            ->first();

        if ($enforceCooldown && $latestActive) {
            $remaining = $latestActive->remainingCooldownSeconds($this->resendDelaySeconds());
            if ($remaining > 0) {
                return [
                    'ok' => false,
                    'error_field' => 'otp',
                    'cooldown' => $remaining,
                    'message' => "Please wait {$remaining} seconds before requesting a new OTP.",
                ];
            }
        }

        // Hit email hourly limiter only once we issue an OTP (prevents locking real users out after typos)
        RateLimiter::hit($emailLimitKey, 3600);

        // 5. Cancel/invalidate all previous active OTPs for this email
        PasswordResetOtp::where('email', $email)
            ->whereNull('used_at')
            ->update(['used_at' => now()]);

        // 6. Generate cryptographically secure 6-digit OTP and store ONLY the hash
        $plainOtp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiryMinutes = $this->expiryMinutes();

        PasswordResetOtp::create([
            'user_id' => $user->id,
            'email' => $email,
            'otp_hash' => Hash::make($plainOtp),
            'expires_at' => now()->addMinutes($expiryMinutes),
            'attempts' => 0,
            'used_at' => null,
            'last_sent_at' => now(),
            'request_ip' => $ip,
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
        ]);

        // 7. Create redacted EmailLog entry (NEVER stores plain OTP!)
        $settings = $this->settings();
        $rule = EmailEventRule::where('event_key', 'auth.password_reset_otp')->first();
        $locale = $settings->default_locale ?: 'en';

        if (!$settings->global_enabled || ($rule && !$rule->is_enabled)) {
            $log = EmailLog::create([
                'event_key' => 'auth.password_reset_otp',
                'recipient_type' => 'customer',
                'recipient_email' => $user->email,
                'recipient_name' => $user->name,
                'locale' => $locale,
                'subject' => 'Password Reset OTP',
                'status' => 'skipped',
                'error_message' => 'Email notifications or auth.password_reset_otp rule is disabled.',
                'related_type' => User::class,
                'related_id' => $user->id,
                'payload_variables' => [
                    'name' => $user->name,
                    'otp' => '******',
                    'expiry_minutes' => (string) $expiryMinutes,
                ],
            ]);
        } else {
            $log = EmailLog::create([
                'event_key' => 'auth.password_reset_otp',
                'recipient_type' => 'customer',
                'recipient_email' => $user->email,
                'recipient_name' => $user->name,
                'locale' => $locale,
                'subject' => 'Your CampusDrop Password Reset OTP',
                'status' => 'pending',
                'attempts' => 0,
                'related_type' => User::class,
                'related_id' => $user->id,
                'payload_variables' => [
                    'name' => $user->name,
                    'otp' => '******', // Redacted — NEVER stored in logs
                    'expiry_minutes' => (string) $expiryMinutes,
                ],
            ]);

            SendPasswordResetOtpJob::dispatch(
                emailLogId: $log->id,
                recipientEmail: $user->email,
                recipientName: $user->name,
                plainOtp: $plainOtp,
                expiryMinutes: $expiryMinutes,
                ipAddress: $ip,
                locale: $locale,
            );
        }

        ActivityLogger::log('otp', 'password_reset.otp_sent', "Password reset OTP queued for {$email}.", 'info', $user->id, [
            'expiry_minutes' => $expiryMinutes,
            'ip' => $ip,
        ]);

        return [
            'ok' => true,
            'error_field' => null,
            'cooldown' => $this->resendDelaySeconds(),
            'message' => "A 6-digit OTP has been sent to {$email}. It expires in {$expiryMinutes} minutes.",
        ];
    }

    /**
     * Verify submitted 6-digit OTP (checks single-use, expiry, max attempts, bcrypt hash).
     */
    public function verifyOtp(string $rawEmail, string $inputOtp, Request $request): array
    {
        $email = strtolower(trim($rawEmail));
        $ip = (string) ($request->ip() ?? 'unknown');
        $maxAttempts = $this->maxAttempts();

        $record = PasswordResetOtp::where('email', $email)
            ->latest('id')
            ->first();

        if (!$record) {
            return ['ok' => false, 'message' => 'No active OTP found. Please request a new OTP.'];
        }

        if ($record->isUsed()) {
            return ['ok' => false, 'message' => 'This OTP has already been used or cancelled. Please request a new OTP.'];
        }

        if ($record->isExpired()) {
            $record->update(['used_at' => now()]);
            ActivityLogger::log('otp', 'password_reset.otp_expired', "Expired reset OTP rejected for {$email}.", 'warning', $record->user_id);
            return ['ok' => false, 'message' => 'This OTP has expired. Please request a new OTP.'];
        }

        if ($record->hasExhaustedAttempts($maxAttempts)) {
            $record->update(['used_at' => now()]);
            ActivityLogger::log('otp', 'password_reset.otp_max_attempts', "Reset OTP invalidated after max attempts for {$email}.", 'danger', $record->user_id);
            return ['ok' => false, 'message' => 'Maximum wrong attempts reached. Please request a new OTP.'];
        }

        if (!Hash::check(trim($inputOtp), $record->otp_hash)) {
            $record->increment('attempts');
            $record->refresh();
            $remaining = max(0, $maxAttempts - $record->attempts);

            if ($remaining === 0) {
                $record->update(['used_at' => now()]);
                ActivityLogger::log('otp', 'password_reset.otp_max_attempts', "Reset OTP failed {$maxAttempts}/{$maxAttempts} attempts for {$email}.", 'danger', $record->user_id);
                return ['ok' => false, 'message' => 'Incorrect OTP. Maximum attempts reached — please request a new OTP.'];
            }

            ActivityLogger::log('otp', 'password_reset.otp_wrong', "Wrong reset OTP entered for {$email} ({$remaining} left).", 'warning', $record->user_id);
            return ['ok' => false, 'message' => "Incorrect OTP code. {$remaining} attempt(s) remaining."];
        }

        // Single-use enforcement: mark used immediately
        $record->update(['used_at' => now()]);

        // Grant short-lived server-side verified session access to /forgot-password/reset
        $request->session()->put(self::SESSION_VERIFIED_KEY, [
            'user_id' => $record->user_id,
            'email' => $email,
            'otp_id' => $record->id,
            'nonce' => Str::random(32),
            'expires_at' => now()->addMinutes(self::VERIFIED_SESSION_TTL_MINUTES)->timestamp,
        ]);

        ActivityLogger::log('otp', 'password_reset.otp_verified', "Password reset OTP verified for {$email}.", 'success', $record->user_id, ['ip' => $ip]);

        return ['ok' => true, 'message' => 'OTP verified! Please enter your new password.'];
    }

    /**
     * Validate the short-lived server-side verified reset session.
     */
    public function getVerifiedSession(Request $request): ?array
    {
        $data = $request->session()->get(self::SESSION_VERIFIED_KEY);
        if (!is_array($data) || empty($data['user_id']) || empty($data['email']) || empty($data['nonce']) || empty($data['expires_at'])) {
            return null;
        }
        if (now()->timestamp > (int) $data['expires_at']) {
            $request->session()->forget(self::SESSION_VERIFIED_KEY);
            return null;
        }
        return $data;
    }

    /**
     * Reset the user's password, log out all other sessions, clear reset state, and send confirmation email.
     */
    public function resetPassword(User $user, string $newPassword, Request $request): void
    {
        $user->forceFill([
            'password' => Hash::make($newPassword),
            'remember_token' => Str::random(60),
        ])->save();

        // Invalidate any remaining OTPs for this account
        PasswordResetOtp::where('email', strtolower($user->email))
            ->whereNull('used_at')
            ->update(['used_at' => now()]);

        // Log out all other active database sessions for this user
        if (Schema::hasTable('sessions')) {
            DB::table('sessions')
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        // Clear password reset session keys
        $request->session()->forget([self::SESSION_PENDING_EMAIL, self::SESSION_VERIFIED_KEY]);

        // Clear rate limiters for a clean login experience
        RateLimiter::clear('pw_reset:captcha_email:' . strtolower($user->email));

        ActivityLogger::log('auth', 'password_reset.completed', "Password reset completed for {$user->email}. Other sessions revoked.", 'success', $user->id);

        // Send "Password changed" email (NEVER includes password or OTP!)
        $ip = (string) ($request->ip() ?? 'unknown');
        $deviceInfo = $this->deviceService->parseUserAgent($request->userAgent());
        $this->emailService->queueEmail(
            eventKey: 'auth.password_changed',
            recipientType: 'customer',
            recipientEmail: $user->email,
            recipientName: $user->name,
            variables: [
                'name' => $user->name,
                'event_time' => now()->format('Y-m-d H:i:s T'),
                'ip_address' => $ip,
                'device_info' => $deviceInfo,
            ],
            dedupeKey: 'auth.password_changed:' . $user->id . ':' . now()->format('YmdHis'),
            relatedType: User::class,
            relatedId: $user->id,
        );
    }

    public function getRemainingCooldownForEmail(?string $email): int
    {
        if (empty($email)) {
            return 0;
        }
        $latest = PasswordResetOtp::where('email', strtolower(trim($email)))
            ->whereNull('used_at')
            ->latest('id')
            ->first();

        return $latest ? $latest->remainingCooldownSeconds($this->resendDelaySeconds()) : 0;
    }
}
