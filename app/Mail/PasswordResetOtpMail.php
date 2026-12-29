<?php

namespace App\Mail;

use App\Models\EmailSetting;
use App\Models\EmailTemplate;
use App\Services\Email\TemplateRenderer;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

/**
 * Dedicated Password Reset OTP mailable.
 * Uses the Admin Email Settings template (auth.password_reset_otp) without storing the OTP in logs.
 */
class PasswordResetOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $renderedSubject;
    public string $renderedHeading;
    public string $renderedBodyHtml;
    public string $renderedBodyText;
    public ?string $renderedFooterHtml;
    public array $branding;

    public function __construct(
        public string $userName,
        public string $plainOtp,
        public int $expiryMinutes,
        public string $ipAddress = 'Unknown',
        public string $emailLocale = 'en',
    ) {
        $this->locale($emailLocale);
        $settings = EmailSetting::current();
        $template = EmailTemplate::where('event_key', 'auth.password_reset_otp')
            ->where('locale', $this->emailLocale)
            ->first()
            ?? EmailTemplate::where('event_key', 'auth.password_reset_otp')
                ->where('locale', 'en')
                ->first();

        $vars = [
            'name' => $this->userName,
            'otp' => $this->plainOtp,
            'expiry_minutes' => (string) $this->expiryMinutes,
            'ip_address' => $this->ipAddress,
            'event_time' => now()->format('Y-m-d H:i:s T'),
        ];

        if ($template) {
            $rendered = app(TemplateRenderer::class)->renderFromTemplate($template, $vars, 'customer');
            $this->renderedSubject = $rendered['subject'];
            $this->renderedHeading = $rendered['heading'];
            // Bold the 6-digit OTP inline wherever it appears inside the rendered body HTML
            $safeOtp = e($this->plainOtp);
            $this->renderedBodyHtml = str_replace(
                $safeOtp,
                '<strong style="font-weight:800; font-size:16px; letter-spacing:2px; color:#111827; font-family:\'SFMono-Regular\', Consolas, Menlo, monospace;">' . $safeOtp . '</strong>',
                $rendered['body_html']
            );
            $this->renderedBodyText = $rendered['body_text'];
            $this->renderedFooterHtml = $rendered['footer_html'];
        } else {
            $safeName = e($this->userName);
            $safeOtp = e($this->plainOtp);
            $this->renderedSubject = 'Your CampusDrop Password Reset OTP';
            $this->renderedHeading = 'Reset Your Password';
            $this->renderedBodyHtml = "Hi {$safeName},<br><br>Your 6-digit OTP is: <strong>{$safeOtp}</strong><br><br>It expires in {$this->expiryMinutes} minutes and can only be used once.";
            $this->renderedBodyText = "Hi {$this->userName},\n\nYour 6-digit OTP is: {$this->plainOtp}\n\nIt expires in {$this->expiryMinutes} minutes and can only be used once.";
            $this->renderedFooterHtml = e($settings->footer_text_en ?: 'CampusDrop Account Security');
        }

        $safeLogo = $settings->brand_logo_url;
        if (!empty($safeLogo) && preg_match('~^https?://(?:127\.0\.0\.1|localhost)(?::\d+)?/~i', (string) $safeLogo)) {
            $safeLogo = null;
        }

        $this->branding = [
            'brand_name' => $settings->brand_name ?: 'CampusDrop',
            'logo_url' => $safeLogo,
            'primary_color' => $settings->brand_primary_color ?: '#7C3AED',
            'accent_color' => $settings->brand_accent_color ?: '#06B6D4',
        ];
    }

    public function envelope(): Envelope
    {
        $settings = EmailSetting::current();
        $fromAddress = $settings->sender_email ?: config('mail.from.address', 'hello@example.com');
        $fromName = $settings->sender_name ?: config('mail.from.name', 'CampusDrop');

        return new Envelope(
            from: new Address($fromAddress, $fromName),
            replyTo: $settings->reply_to_email ? [new Address($settings->reply_to_email, $fromName)] : [],
            subject: $this->renderedSubject,
        );
    }

    public function headers(): Headers
    {
        return new Headers(
            text: [
                'X-Auto-Response-Suppress' => 'OOF, AutoReply',
                'Auto-Submitted' => 'auto-generated',
            ],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.notification',
            text: 'emails.notification-text',
            with: [
                'heading' => $this->renderedHeading,
                'bodyHtml' => $this->renderedBodyHtml,
                'bodyText' => $this->renderedBodyText,
                'otpCode' => $this->plainOtp,
                'buttonText' => null,
                'actionUrl' => null,
                'footerHtml' => $this->renderedFooterHtml,
                'footerText' => strip_tags((string) $this->renderedFooterHtml),
                'branding' => $this->branding,
            ],
        );
    }
}
