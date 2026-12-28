<?php

namespace App\Jobs;

use App\Mail\CampusNotificationMail;
use App\Models\EmailLog;
use App\Models\EmailSetting;
use App\Models\EmailTemplate;
use App\Models\Order;
use App\Services\Email\DynamicMailConfigurator;
use App\Services\Email\OrderInvoicePdfService;
use App\Services\Email\TemplateRenderer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendNotificationEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [30, 120, 300];

    public function __construct(public int $emailLogId)
    {
        $this->afterCommit();
    }

    public function handle(
        TemplateRenderer $renderer,
        DynamicMailConfigurator $mailConfigurator,
        OrderInvoicePdfService $pdfService
    ): void {
        $log = EmailLog::find($this->emailLogId);
        if (!$log || $log->status === 'sent') {
            return;
        }

        $settings = EmailSetting::current();
        if (!$settings->global_enabled && $log->event_key !== 'admin.test_email') {
            $log->update([
                'status' => 'skipped',
                'error_message' => 'Global email notifications disabled.',
            ]);
            return;
        }

        $log->increment('attempts');

        try {
            $variables = is_array($log->payload_variables) ? $log->payload_variables : [];
            $template = EmailTemplate::where('event_key', $log->event_key)
                ->where('locale', $log->locale)
                ->first()
                ?? EmailTemplate::where('event_key', $log->event_key)->where('locale', 'en')->first();

            if ($log->event_key === 'admin.test_email') {
                $rendered = [
                    'subject' => $log->subject,
                    'heading' => $variables['heading'] ?? 'CampusDrop Test Email',
                    'body_html' => nl2br(e($variables['body'] ?? 'Your email configuration is working properly.')),
                    'body_text' => (string) ($variables['body'] ?? 'Your email configuration is working properly.'),
                    'button_text' => $variables['button_text'] ?? null,
                    'footer_html' => e($variables['footer'] ?? $settings->footer_text_en),
                ];
            } elseif ($template) {
                $rendered = $renderer->renderFromTemplate($template, $variables, $log->recipient_type);
            } else {
                throw new \RuntimeException("Missing email template for event '{$log->event_key}' ({$log->locale}).");
            }

            $invoicePdf = null;
            $invoiceFilename = null;
            if ($log->has_invoice_pdf && $log->related_type === Order::class && $log->related_id) {
                $order = Order::with(['items.product', 'user'])->find($log->related_id);
                if ($order) {
                    $invoicePdf = $pdfService->generate($order);
                    $invoiceFilename = "Invoice_{$order->order_number}.pdf";
                }
            }

            $branding = [
                'brand_name' => $settings->brand_name ?: 'CampusDrop',
                'logo_url' => $settings->brand_logo_url,
                'primary_color' => $settings->brand_primary_color ?: '#7C3AED',
                'accent_color' => $settings->brand_accent_color ?: '#06B6D4',
            ];

            $mailerName = $mailConfigurator->apply($settings);

            $mailable = new CampusNotificationMail(
                renderedSubject: $rendered['subject'],
                renderedHeading: $rendered['heading'],
                renderedBodyHtml: $rendered['body_html'],
                renderedBodyText: $rendered['body_text'],
                renderedButtonText: $rendered['button_text'],
                actionUrl: $log->action_url,
                renderedFooterHtml: $rendered['footer_html'],
                branding: $branding,
                invoicePdfBinary: $invoicePdf,
                invoiceFilename: $invoiceFilename,
                replyToAddress: $settings->reply_to_email,
            );

            Mail::mailer($mailerName)->to($log->recipient_email, $log->recipient_name)->send($mailable);

            $log->update([
                'status' => 'sent',
                'subject' => $rendered['subject'],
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
