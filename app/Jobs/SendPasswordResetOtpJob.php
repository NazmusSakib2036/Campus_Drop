<?php

namespace App\Jobs;

use App\Mail\PasswordResetOtpMail;
use App\Models\EmailLog;
use App\Models\EmailSetting;
use App\Services\Email\DynamicMailConfigurator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Encrypted queued job so the plain OTP is NEVER stored in plaintext in the jobs table
 * or in email_logs.
 */
class SendPasswordResetOtpJob implements ShouldQueue, ShouldBeEncrypted
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [15, 60, 180];

    public function __construct(
        public int $emailLogId,
        public string $recipientEmail,
        public string $recipientName,
        public string $plainOtp,
        public int $expiryMinutes,
        public string $ipAddress,
        public string $locale = 'en',
    ) {
        $this->afterCommit();
    }

    public function handle(DynamicMailConfigurator $mailConfigurator): void
    {
        $log = EmailLog::find($this->emailLogId);
        if (!$log || $log->status === 'sent') {
            return;
        }

        $log->increment('attempts');

        try {
            $settings = EmailSetting::current();
            $mailerName = $mailConfigurator->apply($settings);

            $mailable = new PasswordResetOtpMail(
                userName: $this->recipientName,
                plainOtp: $this->plainOtp,
                expiryMinutes: $this->expiryMinutes,
                ipAddress: $this->ipAddress,
                emailLocale: $this->locale,
            );

            Mail::mailer($mailerName)->to($this->recipientEmail, $this->recipientName)->send($mailable);

            $log->update([
                'status' => 'sent',
                'subject' => $mailable->renderedSubject,
                'error_message' => null,
                'sent_at' => now(),
            ]);
        } catch (Throwable $e) {
            $log->update([
                'status' => 'failed',
                'error_message' => mb_substr($e->getMessage(), 0, 1000),
            ]);
            throw $e;
        }
    }

    public function failed(Throwable $exception): void
    {
        $log = EmailLog::find($this->emailLogId);
        if ($log && $log->status !== 'sent') {
            $log->update([
                'status' => 'failed',
                'error_message' => mb_substr($exception->getMessage(), 0, 1000),
            ]);
        }
    }
}
