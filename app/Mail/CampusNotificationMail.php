<?php

namespace App\Mail;

use App\Models\EmailSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

class CampusNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $renderedSubject,
        public string $renderedHeading,
        public string $renderedBodyHtml,
        public string $renderedBodyText,
        public ?string $renderedButtonText = null,
        public ?string $actionUrl = null,
        public ?string $renderedFooterHtml = null,
        public array $branding = [],
        public ?string $invoicePdfBinary = null,
        public ?string $invoiceFilename = null,
        public ?string $replyToAddress = null,
    ) {
    }

    public function envelope(): Envelope
    {
        $settings = EmailSetting::current();
        $fromAddress = $settings->sender_email ?: config('mail.from.address', 'hello@example.com');
        $fromName = $settings->sender_name ?: config('mail.from.name', 'CampusDrop');
        $replyTo = $this->replyToAddress ?: ($settings->reply_to_email ?: $fromAddress);

        return new Envelope(
            from: new Address($fromAddress, $fromName),
            replyTo: $replyTo ? [new Address($replyTo, $fromName)] : [],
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
        $safeLogo = $this->branding['logo_url'] ?? null;
        if (!empty($safeLogo) && preg_match('~^https?://(?:127\.0\.0\.1|localhost)(?::\d+)?/~i', (string) $safeLogo)) {
            $safeLogo = null;
        }
        $brandingClean = array_merge($this->branding, ['logo_url' => $safeLogo]);

        return new Content(
            view: 'emails.notification',
            text: 'emails.notification-text',
            with: [
                'heading' => $this->renderedHeading,
                'bodyHtml' => $this->renderedBodyHtml,
                'bodyText' => $this->renderedBodyText,
                'buttonText' => $this->renderedButtonText,
                'actionUrl' => $this->actionUrl,
                'footerHtml' => $this->renderedFooterHtml,
                'footerText' => strip_tags((string) $this->renderedFooterHtml),
                'branding' => $brandingClean,
            ],
        );
    }

    public function attachments(): array
    {
        if (empty($this->invoicePdfBinary)) {
            return [];
        }

        return [
            Attachment::fromData(
                fn () => $this->invoicePdfBinary,
                $this->invoiceFilename ?: 'CampusDrop_Invoice.pdf'
            )->withMime('application/pdf'),
        ];
    }
}
