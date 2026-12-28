<?php

namespace App\Services\Email;

use App\Models\EmailSetting;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;

class DynamicMailConfigurator
{
    /**
     * Apply Admin Panel encrypted SMTP/API settings at runtime when override is enabled.
     * Falls back cleanly to .env MAIL_* settings when disabled.
     */
    public function apply(?EmailSetting $settings = null): string
    {
        $settings ??= EmailSetting::current();

        if (!empty($settings->sender_email)) {
            Config::set('mail.from.address', $settings->sender_email);
        }
        if (!empty($settings->sender_name)) {
            Config::set('mail.from.name', $settings->sender_name);
        }

        if (!$settings->use_db_mailer_override) {
            return (string) config('mail.default', 'smtp');
        }

        $driver = $settings->mail_driver ?: 'smtp';

        if (in_array($driver, ['smtp', 'brevo'], true)) {
            $scheme = $settings->smtp_encryption === 'ssl' ? 'smtps' : ($settings->smtp_encryption === 'none' ? null : 'smtp');
            $defaultHost = $driver === 'brevo' ? 'smtp-relay.brevo.com' : config('mail.mailers.smtp.host', '127.0.0.1');
            $password = $driver === 'brevo'
                ? ($settings->getDecryptedApiKey() ?: $settings->getDecryptedSmtpPassword())
                : $settings->getDecryptedSmtpPassword();

            Config::set('mail.mailers.dynamic_smtp', [
                'transport' => 'smtp',
                'scheme' => $scheme,
                'host' => $settings->smtp_host ?: $defaultHost,
                'port' => $settings->smtp_port ?: 587,
                'username' => $settings->getDecryptedSmtpUsername(),
                'password' => $password,
                'timeout' => 15,
                'local_domain' => parse_url((string) config('app.url', 'http://localhost'), PHP_URL_HOST) ?: 'localhost',
            ]);
            Mail::purge('dynamic_smtp');
            return 'dynamic_smtp';
        }

        if ($driver === 'log') {
            return 'log';
        }

        if ($driver === 'ses') {
            if (!empty($settings->ses_region)) {
                Config::set('services.ses.region', $settings->ses_region);
            }
            return 'ses';
        }

        if ($driver === 'resend') {
            if ($apiKey = $settings->getDecryptedApiKey()) {
                Config::set('services.resend.key', $apiKey);
            }
            return 'resend';
        }

        return (string) config('mail.default', 'smtp');
    }
}
