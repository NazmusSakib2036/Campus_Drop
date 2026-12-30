<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailEventRule;
use App\Models\EmailLog;
use App\Models\EmailSetting;
use App\Models\EmailTemplate;
use App\Models\EmailTemplateVersion;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Email\EmailNotificationService;
use App\Services\Email\TemplateRenderer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class EmailSettingsController extends Controller
{
    public function index(Request $request)
    {
        // Auto-seed default event rules & EN/BN templates if tables are empty (e.g. fresh live deploy)
        if (EmailEventRule::count() === 0 || EmailTemplate::count() === 0) {
            app(\Database\Seeders\EmailSystemSeeder::class)->run();
        }

        $settings = EmailSetting::current();
        $rules = EmailEventRule::orderBy('sort_order')->get();
        $templates = EmailTemplate::with(['versions.author'])->orderBy('event_key')->orderBy('locale')->get();
        $admins = User::whereIn('role', ['admin', 'super_admin'])->orderBy('name')->get(['id', 'name', 'email', 'role']);

        $activeTab = $request->query('tab', 'overview');

        // Dashboard metrics
        $stats = [
            'sent' => EmailLog::where('status', 'sent')->count(),
            'failed' => EmailLog::where('status', 'failed')->count(),
            'pending' => EmailLog::where('status', 'pending')->count(),
            'skipped' => EmailLog::where('status', 'skipped')->count(),
            'queue_jobs' => DB::getSchemaBuilder()->hasTable('jobs') ? DB::table('jobs')->count() : 0,
            'failed_jobs' => DB::getSchemaBuilder()->hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0,
        ];

        // Email Logs query with search + filters
        $logsQuery = EmailLog::query()->latest();
        if ($request->filled('log_status') && $request->query('log_status') !== 'all') {
            $logsQuery->where('status', $request->query('log_status'));
        }
        if ($request->filled('log_event') && $request->query('log_event') !== 'all') {
            $logsQuery->where('event_key', $request->query('log_event'));
        }
        if ($request->filled('log_recipient_type') && $request->query('log_recipient_type') !== 'all') {
            $logsQuery->where('recipient_type', $request->query('log_recipient_type'));
        }
        if ($request->filled('log_search')) {
            $term = '%' . trim((string) $request->query('log_search')) . '%';
            $logsQuery->where(function ($q) use ($term) {
                $q->where('recipient_email', 'like', $term)
                    ->orWhere('subject', 'like', $term)
                    ->orWhere('event_key', 'like', $term)
                    ->orWhere('error_message', 'like', $term);
            });
        }
        $logs = $logsQuery->paginate(20)->withQueryString();

        $templatesByEvent = $templates->groupBy('event_key');

        return view('admin.email-settings', compact(
            'settings',
            'rules',
            'templates',
            'templatesByEvent',
            'admins',
            'stats',
            'logs',
            'activeTab'
        ));
    }

    public function updateGeneral(Request $request)
    {
        $validated = $request->validate([
            'global_enabled' => 'nullable|boolean',
            'default_locale' => 'required|in:en,bn',
            'login_alert_mode' => 'required|in:every_login,new_device_ip,daily_summary',
            'attach_invoice_pdf' => 'nullable|boolean',
            'rate_limit_login_per_hour' => 'required|integer|min:1|max:500',
            'rate_limit_register_per_hour' => 'required|integer|min:1|max:500',
            'reset_otp_expiry_minutes' => 'nullable|integer|min:1|max:60',
            'reset_otp_resend_delay_seconds' => 'nullable|integer|min:10|max:600',
            'reset_otp_max_attempts' => 'nullable|integer|min:1|max:20',
            'reset_otp_max_requests_per_hour' => 'nullable|integer|min:1|max:50',
            'reset_otp_captcha_threshold' => 'nullable|integer|min:1|max:20',
        ]);

        $settings = EmailSetting::current();
        $settings->update([
            'global_enabled' => $request->boolean('global_enabled'),
            'default_locale' => $validated['default_locale'],
            'login_alert_mode' => $validated['login_alert_mode'],
            'attach_invoice_pdf' => $request->boolean('attach_invoice_pdf'),
            'rate_limit_login_per_hour' => $validated['rate_limit_login_per_hour'],
            'rate_limit_register_per_hour' => $validated['rate_limit_register_per_hour'],
            'reset_otp_expiry_minutes' => $validated['reset_otp_expiry_minutes'] ?? $settings->reset_otp_expiry_minutes ?? 5,
            'reset_otp_resend_delay_seconds' => $validated['reset_otp_resend_delay_seconds'] ?? $settings->reset_otp_resend_delay_seconds ?? 60,
            'reset_otp_max_attempts' => $validated['reset_otp_max_attempts'] ?? $settings->reset_otp_max_attempts ?? 5,
            'reset_otp_max_requests_per_hour' => $validated['reset_otp_max_requests_per_hour'] ?? $settings->reset_otp_max_requests_per_hour ?? 3,
            'reset_otp_captcha_threshold' => $validated['reset_otp_captcha_threshold'] ?? $settings->reset_otp_captcha_threshold ?? 2,
            'updated_by' => Auth::id(),
        ]);

        ActivityLogger::log('admin', 'email.settings_updated', 'Global email settings updated.', 'info', Auth::id(), [
            'global_enabled' => $settings->global_enabled,
            'login_alert_mode' => $settings->login_alert_mode,
        ]);

        return redirect()->route('admin.email-settings', ['tab' => 'overview'])
            ->with('success', 'Global email settings saved successfully!');
    }

    public function updateEvents(Request $request)
    {
        $inputRules = $request->input('rules', []);
        $allRules = EmailEventRule::all();

        foreach ($allRules as $rule) {
            $row = $inputRules[$rule->id] ?? [];
            $adminIds = isset($row['admin_recipient_ids']) && is_array($row['admin_recipient_ids'])
                ? array_values(array_map('intval', array_filter($row['admin_recipient_ids'])))
                : [];
            $extraRaw = trim((string) ($row['extra_recipient_emails'] ?? ''));
            $extraEmails = [];
            if ($extraRaw !== '') {
                foreach (preg_split('/[\s,;]+/', $extraRaw) as $email) {
                    $clean = trim($email);
                    if ($clean !== '' && filter_var($clean, FILTER_VALIDATE_EMAIL)) {
                        $extraEmails[] = strtolower($clean);
                    }
                }
            }

            $rule->update([
                'is_enabled' => !empty($row['is_enabled']),
                'attach_invoice_pdf' => !empty($row['attach_invoice_pdf']),
                'admin_recipient_ids' => $rule->recipient_type === 'admin' ? $adminIds : null,
                'extra_recipient_emails' => $rule->recipient_type === 'admin' ? array_values(array_unique($extraEmails)) : [],
            ]);
        }

        ActivityLogger::log('admin', 'email.events_updated', 'Email event rules and recipients updated.', 'info', Auth::id());

        return redirect()->route('admin.email-settings', ['tab' => 'events'])
            ->with('success', 'Event notification toggles and recipient lists saved!');
    }

    public function updateBrandingAndSmtp(Request $request)
    {
        $validated = $request->validate([
            'brand_name' => 'required|string|max:120',
            'brand_logo_url' => 'nullable|string|max:500',
            'brand_primary_color' => 'required|string|max:20',
            'brand_accent_color' => 'required|string|max:20',
            'sender_name' => 'required|string|max:120',
            'sender_email' => 'required|email|max:190',
            'reply_to_email' => 'nullable|email|max:190',
            'footer_text_en' => 'nullable|string|max:500',
            'footer_text_bn' => 'nullable|string|max:500',
            'mail_driver' => 'required|in:smtp,brevo,ses,resend,log',
            'smtp_host' => 'nullable|string|max:190',
            'smtp_port' => 'nullable|integer|min:1|max:65535',
            'smtp_encryption' => 'nullable|in:tls,ssl,none',
            'smtp_username' => 'nullable|string|max:255',
            'smtp_password' => 'nullable|string|max:500',
            'api_key' => 'nullable|string|max:500',
            'ses_region' => 'nullable|string|max:60',
            'use_db_mailer_override' => 'nullable|boolean',
        ]);

        $settings = EmailSetting::current();
        $settings->fill([
            'brand_name' => $validated['brand_name'],
            'brand_logo_url' => $validated['brand_logo_url'] ?? null,
            'brand_primary_color' => $validated['brand_primary_color'],
            'brand_accent_color' => $validated['brand_accent_color'],
            'sender_name' => $validated['sender_name'],
            'sender_email' => $validated['sender_email'],
            'reply_to_email' => $validated['reply_to_email'] ?: $validated['sender_email'],
            'footer_text_en' => $validated['footer_text_en'] ?? '',
            'footer_text_bn' => $validated['footer_text_bn'] ?? '',
            'mail_driver' => $validated['mail_driver'],
            'smtp_host' => $validated['smtp_host'] ?? null,
            'smtp_port' => $validated['smtp_port'] ?: 587,
            'smtp_encryption' => $validated['smtp_encryption'] ?: 'tls',
            'ses_region' => $validated['ses_region'] ?? null,
            'use_db_mailer_override' => $request->boolean('use_db_mailer_override'),
            'updated_by' => Auth::id(),
        ]);

        // Encrypt credentials only when a new non-empty value is supplied (never log secrets)
        if (!empty($validated['smtp_username'])) {
            $settings->setEncryptedField('smtp_username_encrypted', $validated['smtp_username']);
        }
        if (!empty($validated['smtp_password'])) {
            $settings->setEncryptedField('smtp_password_encrypted', $validated['smtp_password']);
        }
        if (!empty($validated['api_key'])) {
            $settings->setEncryptedField('api_key_encrypted', $validated['api_key']);
        }

        $settings->save();

        ActivityLogger::log('admin', 'email.smtp_updated', "Email branding & mailer settings updated (driver: {$settings->mail_driver}).", 'info', Auth::id());

        return redirect()->route('admin.email-settings', ['tab' => 'smtp'])
            ->with('success', 'Branding and encrypted SMTP/API settings saved!');
    }

    public function updateTemplate(Request $request, EmailTemplate $template)
    {
        $validated = $request->validate([
            'subject' => 'required|string|max:255',
            'heading' => 'required|string|max:255',
            'body' => 'required|string',
            'button_text' => 'nullable|string|max:120',
            'footer' => 'nullable|string|max:500',
            'change_note' => 'nullable|string|max:255',
        ]);

        $template->update([
            'subject' => $validated['subject'],
            'heading' => $validated['heading'],
            'body' => $validated['body'],
            'button_text' => $validated['button_text'] ?? null,
            'footer' => $validated['footer'] ?? null,
            'updated_by' => Auth::id(),
        ]);

        $template->snapshotVersion(Auth::id(), $validated['change_note'] ?: 'Edited in Email Settings');

        ActivityLogger::log('admin', 'email.template_updated', "Updated email template {$template->event_key} ({$template->locale}).", 'info', Auth::id());

        return redirect()->route('admin.email-settings', ['tab' => 'templates', 'event' => $template->event_key, 'locale' => $template->locale])
            ->with('success', "Template '{$template->event_key}' (" . strtoupper($template->locale) . ') saved with version snapshot!');
    }

    public function restoreTemplateDefault(EmailTemplate $template)
    {
        $template->restoreDefault(Auth::id());
        ActivityLogger::log('admin', 'email.template_restored', "Restored default template {$template->event_key} ({$template->locale}).", 'info', Auth::id());

        return redirect()->route('admin.email-settings', ['tab' => 'templates', 'event' => $template->event_key, 'locale' => $template->locale])
            ->with('success', 'Template restored to factory default.');
    }

    public function rollbackTemplateVersion(EmailTemplate $template, EmailTemplateVersion $version)
    {
        if ($version->email_template_id !== $template->id) {
            abort(404);
        }

        $template->update([
            'subject' => $version->subject,
            'heading' => $version->heading,
            'body' => $version->body,
            'button_text' => $version->button_text,
            'footer' => $version->footer,
            'updated_by' => Auth::id(),
        ]);
        $template->snapshotVersion(Auth::id(), "Rolled back to v{$version->version_number}");

        return redirect()->route('admin.email-settings', ['tab' => 'templates', 'event' => $template->event_key, 'locale' => $template->locale])
            ->with('success', "Rolled back to version v{$version->version_number}.");
    }

    public function previewTemplate(Request $request, TemplateRenderer $renderer)
    {
        $validated = $request->validate([
            'event_key' => 'required|string',
            'subject' => 'nullable|string',
            'heading' => 'nullable|string',
            'body' => 'nullable|string',
            'button_text' => 'nullable|string',
            'footer' => 'nullable|string',
        ]);

        $tpl = EmailTemplate::where('event_key', $validated['event_key'])->first();
        $rule = EmailEventRule::where('event_key', $validated['event_key'])->first();
        $allowed = is_array($tpl?->allowed_variables) ? $tpl->allowed_variables : [];
        $sampleVars = $this->sampleVariables();

        $rendered = $renderer->render(
            (string) ($validated['subject'] ?? ''),
            (string) ($validated['heading'] ?? ''),
            (string) ($validated['body'] ?? ''),
            $validated['button_text'] ?? null,
            $validated['footer'] ?? null,
            $sampleVars,
            $allowed,
            $rule?->recipient_type ?? 'customer'
        );

        $settings = EmailSetting::current();
        $html = view('emails.notification', [
            'heading' => $rendered['heading'],
            'bodyHtml' => $rendered['body_html'],
            'buttonText' => $rendered['button_text'],
            'actionUrl' => url('/'),
            'footerHtml' => $rendered['footer_html'],
            'branding' => [
                'brand_name' => $settings->brand_name ?: 'CampusDrop',
                'logo_url' => $settings->brand_logo_url,
                'primary_color' => $settings->brand_primary_color ?: '#7C3AED',
                'accent_color' => $settings->brand_accent_color ?: '#06B6D4',
            ],
        ])->render();

        return response()->json([
            'success' => true,
            'subject' => $rendered['subject'],
            'html' => $html,
        ]);
    }

    public function sendTestEmail(Request $request, EmailNotificationService $emailService)
    {
        $validated = $request->validate([
            'test_email' => 'required|email|max:190',
            'event_key' => 'nullable|string',
            'locale' => 'nullable|in:en,bn',
        ]);

        $emailService->queueEmail(
            eventKey: 'admin.test_email',
            recipientType: 'test',
            recipientEmail: $validated['test_email'],
            recipientName: 'Test Recipient',
            variables: [
                'subject' => 'CampusDrop Email System Test',
                'heading' => 'CampusDrop Email System Test',
                'body' => "This is a test notification from CampusDrop Admin Email Settings.\nEvent Context: " . ($validated['event_key'] ?? 'general') . "\nTime: " . now()->format('Y-m-d H:i:s T'),
                'button_text' => 'Open Admin Panel',
                'footer' => EmailSetting::current()->footer_text_en,
            ],
            actionUrl: route('admin.email-settings'),
            dedupeKey: null,
            locale: $validated['locale'] ?? 'en'
        );

        ActivityLogger::log('admin', 'email.test_queued', "Test email queued to {$validated['test_email']}.", 'info', Auth::id());

        return back()->with('success', "Test email queued to {$validated['test_email']}! Check Email Logs (and ensure queue worker is running).");
    }

    public function resendLog(EmailLog $log, EmailNotificationService $emailService)
    {
        if ($log->event_key === 'auth.password_reset_otp') {
            return redirect()->route('admin.email-settings', ['tab' => 'logs'])
                ->with('error', 'For security, password reset OTP codes are never stored and cannot be resent from logs. The user must request a new OTP.');
        }

        $emailService->resendLog($log);
        ActivityLogger::log('admin', 'email.log_resent', "Manually resent email log #{$log->id} ({$log->event_key}) to {$log->recipient_email}.", 'info', Auth::id());

        return redirect()->route('admin.email-settings', ['tab' => 'logs'])
            ->with('success', "Email #{$log->id} re-queued for delivery to {$log->recipient_email}.");
    }

    private function sampleVariables(): array
    {
        return [
            'name' => 'Rahim Ahmed',
            'otp' => '482910',
            'expiry_minutes' => (string) (EmailSetting::current()->reset_otp_expiry_minutes ?: 5),
            'user_name' => 'Rahim Ahmed',
            'user_email' => 'rahim@example.com',
            'user_phone' => '01712345678',
            'user_role' => 'Customer',
            'event_time' => now()->format('Y-m-d H:i:s T'),
            'ip_address' => '103.120.44.12',
            'device_info' => 'Chrome on Windows (Desktop)',
            'location' => 'Dhaka, Bangladesh',
            'admin_url' => route('admin.dashboard'),
            'summary_date' => now()->toDateString(),
            'login_count' => '12',
            'summary_rows' => "- Rahim Ahmed (rahim@example.com) — 103.120.44.12 — Chrome on Windows\n- Nusrat Jahan (nusrat@example.com) — 103.120.44.88 — Safari on iOS",
            'customer_name' => 'Rahim Ahmed',
            'customer_email' => 'rahim@example.com',
            'customer_phone' => '01712345678',
            'supplier_name' => 'Apex Knitwear Ltd.',
            'order_number' => 'CD-261229-AB12C',
            'order_items' => "- Apex Pro Cyber Esports Jersey (Size L, #0F172A) x 20 @ BDT 352.80 = BDT 7,056.00",
            'total_quantity' => '20',
            'order_subtotal' => 'BDT 7,056.00',
            'order_shipping' => 'FREE',
            'order_total' => 'BDT 7,056.00',
            'payment_method' => 'COD',
            'payment_status' => 'UNPAID',
            'status' => 'Shipped',
            'status_comment' => 'Dispatched via campus courier.',
            'shipping_address' => "Rahim Ahmed\n01712345678\nNorthern University Bangladesh (NUB)\nUttara Campus, Dhaka",
            'tracking_link' => url('/track/sample-secure-token-preview'),
            'order_url' => route('admin.orders'),
            'supplier_order_url' => route('supplier.portal'),
        ];
    }
}
