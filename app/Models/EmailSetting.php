<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class EmailSetting extends Model
{
    protected $fillable = [
        'global_enabled',
        'default_locale',
        'login_alert_mode',
        'attach_invoice_pdf',
        'rate_limit_login_per_hour',
        'rate_limit_register_per_hour',
        'reset_otp_expiry_minutes',
        'reset_otp_resend_delay_seconds',
        'reset_otp_max_attempts',
        'reset_otp_max_requests_per_hour',
        'reset_otp_captcha_threshold',
        'brand_name',
        'brand_logo_url',
        'brand_primary_color',
        'brand_accent_color',
        'sender_name',
        'sender_email',
        'reply_to_email',
        'footer_text_en',
        'footer_text_bn',
        'mail_driver',
        'smtp_host',
        'smtp_port',
        'smtp_encryption',
        'smtp_username_encrypted',
        'smtp_password_encrypted',
        'api_key_encrypted',
        'ses_region',
        'use_db_mailer_override',
        'updated_by',
    ];

    protected $hidden = [
        'smtp_username_encrypted',
        'smtp_password_encrypted',
        'api_key_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'global_enabled' => 'boolean',
            'attach_invoice_pdf' => 'boolean',
            'use_db_mailer_override' => 'boolean',
            'smtp_port' => 'integer',
            'rate_limit_login_per_hour' => 'integer',
            'rate_limit_register_per_hour' => 'integer',
            'reset_otp_expiry_minutes' => 'integer',
            'reset_otp_resend_delay_seconds' => 'integer',
            'reset_otp_max_attempts' => 'integer',
            'reset_otp_max_requests_per_hour' => 'integer',
            'reset_otp_captcha_threshold' => 'integer',
        ];
    }

    public static function current(): self
    {
        return static::firstOrCreate([], [
            'global_enabled' => true,
            'default_locale' => 'en',
            'login_alert_mode' => 'new_device_ip',
            'attach_invoice_pdf' => true,
            'brand_name' => config('app.name', 'CampusDrop'),
            'sender_name' => config('mail.from.name', 'CampusDrop'),
            'sender_email' => config('mail.from.address'),
            'reply_to_email' => config('mail.from.address'),
            'mail_driver' => config('mail.default', 'smtp'),
            'smtp_host' => config('mail.mailers.smtp.host'),
            'smtp_port' => (int) (config('mail.mailers.smtp.port') ?: 587),
            'smtp_encryption' => 'tls',
            'use_db_mailer_override' => false,
        ]);
    }

    public function setSmtpUsernameAttribute(?string $value): void
    {
        $this->attributes['smtp_username_encrypted'] = $value !== null && $value !== ''
            ? Crypt::encryptString($value)
            : null;
    }

    public function getDecryptedSmtpUsername(): ?string
    {
        return $this->decryptSafe($this->attributes['smtp_username_encrypted'] ?? null);
    }

    public function getDecryptedSmtpPassword(): ?string
    {
        return $this->decryptSafe($this->attributes['smtp_password_encrypted'] ?? null);
    }

    public function getDecryptedApiKey(): ?string
    {
        return $this->decryptSafe($this->attributes['api_key_encrypted'] ?? null);
    }

    public function hasSmtpPassword(): bool
    {
        return !empty($this->attributes['smtp_password_encrypted']);
    }

    public function hasApiKey(): bool
    {
        return !empty($this->attributes['api_key_encrypted']);
    }

    public function setEncryptedField(string $column, ?string $plainValue): void
    {
        if (!in_array($column, ['smtp_username_encrypted', 'smtp_password_encrypted', 'api_key_encrypted'], true)) {
            return;
        }
        if ($plainValue === null || $plainValue === '') {
            return;
        }
        $this->attributes[$column] = Crypt::encryptString($plainValue);
    }

    private function decryptSafe(?string $cipher): ?string
    {
        if (empty($cipher)) {
            return null;
        }
        try {
            return Crypt::decryptString($cipher);
        } catch (\Throwable) {
            return null;
        }
    }
}
