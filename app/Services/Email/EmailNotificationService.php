<?php

namespace App\Services\Email;

use App\Jobs\SendNotificationEmailJob;
use App\Models\EmailEventRule;
use App\Models\EmailLog;
use App\Models\EmailSetting;
use App\Models\EmailTemplate;
use App\Models\Order;
use App\Models\Supplier;
use App\Models\User;
use App\Models\UserLoginDevice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

class EmailNotificationService
{
    public function __construct(
        private DeviceAndLocationService $deviceService,
        private TemplateRenderer $renderer
    ) {
    }

    /* ==================== AUTH EVENTS (ADMIN) ==================== */

    public function notifyAdminUserRegistered(User $user, ?Request $request = null): void
    {
        try {
            $settings = EmailSetting::current();
            $ip = $request?->ip() ?? 'unknown';
            $rateKey = "email:admin_reg:{$ip}";
            if (RateLimiter::tooManyAttempts($rateKey, max(1, (int) $settings->rate_limit_register_per_hour))) {
                return;
            }
            RateLimiter::hit($rateKey, 3600);

            $deviceInfo = $this->deviceService->parseUserAgent($request?->userAgent());
            $vars = [
                'user_name' => (string) $user->name,
                'user_email' => (string) $user->email,
                'user_phone' => (string) ($user->phone ?: 'N/A'),
                'user_role' => ucwords(str_replace('_', ' ', (string) $user->role)),
                'event_time' => now()->format('Y-m-d H:i:s T'),
                'ip_address' => (string) $ip,
                'device_info' => $deviceInfo,
                'admin_url' => route('admin.users'),
            ];

            $this->dispatchToAdmins(
                eventKey: 'admin.user_registered',
                variables: $vars,
                actionUrl: route('admin.users'),
                dedupePrefix: "admin.user_registered:{$user->id}",
                relatedType: User::class,
                relatedId: $user->id
            );
        } catch (\Throwable $e) {
            Log::warning('Email notifyAdminUserRegistered failed: ' . $e->getMessage());
        }
    }

    public function notifyAdminUserLogin(User $user, ?Request $request = null): void
    {
        try {
            $settings = EmailSetting::current();
            $ip = $request?->ip() ?? 'unknown';
            $ua = $request?->userAgent() ?? '';
            $deviceInfo = $this->deviceService->parseUserAgent($ua);
            $location = $this->deviceService->resolveLocation($ip);
            $fingerprint = $this->deviceService->makeFingerprint($ip, $ua);

            // Track device/IP history per user
            $existingDevice = UserLoginDevice::where('user_id', $user->id)
                ->where('fingerprint', $fingerprint)
                ->first();
            $isNewDevice = $existingDevice === null;

            if ($existingDevice) {
                $existingDevice->update([
                    'last_seen_at' => now(),
                    'device_summary' => $deviceInfo,
                    'location' => $location,
                    'included_in_daily_summary' => false,
                ]);
            } else {
                UserLoginDevice::create([
                    'user_id' => $user->id,
                    'fingerprint' => $fingerprint,
                    'ip_address' => $ip,
                    'device_summary' => $deviceInfo,
                    'location' => $location,
                    'first_seen_at' => now(),
                    'last_seen_at' => now(),
                    'included_in_daily_summary' => false,
                ]);
            }

            $mode = $settings->login_alert_mode ?: 'new_device_ip';
            if ($mode === 'daily_summary') {
                return; // Handled by email:send-login-summary scheduled command
            }
            if ($mode === 'new_device_ip' && !$isNewDevice) {
                return;
            }

            // Rate limit login alerts per user/IP to prevent inbox flooding
            $rateKey = "email:admin_login:{$user->id}:{$ip}";
            if (RateLimiter::tooManyAttempts($rateKey, max(1, (int) $settings->rate_limit_login_per_hour))) {
                return;
            }
            RateLimiter::hit($rateKey, 3600);

            $vars = [
                'user_name' => (string) $user->name,
                'user_email' => (string) $user->email,
                'event_time' => now()->format('Y-m-d H:i:s T'),
                'ip_address' => (string) $ip,
                'device_info' => $deviceInfo,
                'location' => $location,
                'admin_url' => route('admin.dashboard'),
            ];

            $minuteBucket = now()->format('YmdHi');
            $this->dispatchToAdmins(
                eventKey: 'admin.user_login',
                variables: $vars,
                actionUrl: route('admin.dashboard'),
                dedupePrefix: "admin.user_login:{$user->id}:{$fingerprint}:{$minuteBucket}",
                relatedType: User::class,
                relatedId: $user->id
            );
        } catch (\Throwable $e) {
            Log::warning('Email notifyAdminUserLogin failed: ' . $e->getMessage());
        }
    }

    /* ==================== ORDER EVENTS ==================== */

    public function notifyOrderCreated(Order $order): void
    {
        try {
            $order->loadMissing(['items.product', 'user']);
            $addr = is_array($order->shipping_address) ? $order->shipping_address : [];
            $itemsSummary = $this->formatOrderItems($order, includePrices: true);
            $totalQty = (int) $order->items->sum('quantity');
            $shippingText = $this->formatShippingAddress($addr);

            // 1. Admin New Order Alert
            $adminVars = [
                'order_number' => (string) $order->order_number,
                'customer_name' => (string) ($addr['full_name'] ?? $order->user?->name ?? 'Customer'),
                'customer_email' => (string) ($order->user?->email ?? 'N/A'),
                'customer_phone' => (string) ($addr['phone'] ?? $order->user?->phone ?? 'N/A'),
                'order_items' => $itemsSummary,
                'total_quantity' => (string) $totalQty,
                'order_subtotal' => 'BDT ' . number_format((float) $order->subtotal, 2),
                'order_total' => 'BDT ' . number_format((float) $order->total, 2),
                'payment_method' => strtoupper((string) $order->payment_method),
                'payment_status' => strtoupper((string) $order->payment_status),
                'shipping_address' => $shippingText,
                'order_url' => route('admin.orders.show', $order->id),
            ];
            $this->dispatchToAdmins(
                eventKey: 'admin.order_created',
                variables: $adminVars,
                actionUrl: route('admin.orders.show', $order->id),
                dedupePrefix: "admin.order_created:{$order->id}",
                relatedType: Order::class,
                relatedId: $order->id,
                allowPdf: true
            );

            // 2. Customer Order Confirmation (STRICTLY zero supplier info)
            if ($order->user?->email) {
                $custVars = [
                    'customer_name' => (string) ($addr['full_name'] ?? $order->user->name),
                    'order_number' => (string) $order->order_number,
                    'order_items' => $itemsSummary,
                    'total_quantity' => (string) $totalQty,
                    'order_subtotal' => 'BDT ' . number_format((float) $order->subtotal, 2),
                    'order_shipping' => ((float) $order->shipping_fee > 0) ? 'BDT ' . number_format((float) $order->shipping_fee, 2) : 'FREE',
                    'order_total' => 'BDT ' . number_format((float) $order->total, 2),
                    'payment_method' => strtoupper((string) $order->payment_method),
                    'shipping_address' => $shippingText,
                    'tracking_link' => $order->tracking_url,
                ];
                $this->queueEmail(
                    eventKey: 'customer.order_confirmation',
                    recipientType: 'customer',
                    recipientEmail: $order->user->email,
                    recipientName: $order->user->name,
                    variables: $custVars,
                    actionUrl: $order->tracking_url,
                    dedupeKey: "customer.order_confirmation:{$order->id}",
                    relatedType: Order::class,
                    relatedId: $order->id,
                    allowPdf: true
                );
            }
        } catch (\Throwable $e) {
            Log::warning('Email notifyOrderCreated failed: ' . $e->getMessage());
        }
    }

    public function notifySupplierAssigned(Order $order, Supplier $newSupplier, ?int $previousSupplierId = null): void
    {
        try {
            $order->loadMissing(['items.product', 'user']);
            $newSupplier->loadMissing('user');
            $addr = is_array($order->shipping_address) ? $order->shipping_address : [];
            $totalQty = (int) $order->items->sum('quantity');
            $assignmentToken = now()->format('YmdHis');

            // 1. Notify previous supplier if this is a reassignment
            if ($previousSupplierId && $previousSupplierId !== (int) $newSupplier->id) {
                $oldSupplier = Supplier::with('user')->find($previousSupplierId);
                $oldEmail = $oldSupplier?->user?->email;
                if ($oldEmail) {
                    $this->queueEmail(
                        eventKey: 'supplier.order_reassigned',
                        recipientType: 'supplier',
                        recipientEmail: $oldEmail,
                        recipientName: $oldSupplier->company_name,
                        variables: [
                            'supplier_name' => (string) $oldSupplier->company_name,
                            'order_number' => (string) $order->order_number,
                            'total_quantity' => (string) $totalQty,
                            'supplier_order_url' => route('supplier.portal'),
                        ],
                        actionUrl: route('supplier.portal'),
                        dedupeKey: "supplier.order_reassigned:{$order->id}:{$oldSupplier->id}:{$assignmentToken}",
                        relatedType: Order::class,
                        relatedId: $order->id
                    );
                }
            }

            // 2. Notify newly assigned supplier (ONLY fulfillment info — NO platform commission / margin / payout secrets)
            $newEmail = $newSupplier->user?->email;
            if ($newEmail) {
                $this->queueEmail(
                    eventKey: 'supplier.order_assigned',
                    recipientType: 'supplier',
                    recipientEmail: $newEmail,
                    recipientName: $newSupplier->company_name,
                    variables: [
                        'supplier_name' => (string) $newSupplier->company_name,
                        'order_number' => (string) $order->order_number,
                        'order_items' => $this->formatOrderItems($order, includePrices: false),
                        'total_quantity' => (string) $totalQty,
                        'shipping_address' => $this->formatShippingAddress($addr),
                        'supplier_order_url' => route('supplier.portal'),
                    ],
                    actionUrl: route('supplier.portal'),
                    dedupeKey: "supplier.order_assigned:{$order->id}:{$newSupplier->id}:{$assignmentToken}",
                    relatedType: Order::class,
                    relatedId: $order->id
                );
            }

            // 3. Notify customer that order is Assigned (NEVER include supplier identity!)
            $this->notifyCustomerOrderStatus($order, 'supplier_assigned', 'Your order has been assigned to our production team.');
        } catch (\Throwable $e) {
            Log::warning('Email notifySupplierAssigned failed: ' . $e->getMessage());
        }
    }

    public function notifyCustomerOrderStatus(Order $order, string $newStatus, ?string $comment = null): void
    {
        try {
            $order->loadMissing(['items.product', 'user', 'supplier.user']);
            $eventKey = $this->mapStatusToCustomerEventKey($newStatus);

            if ($eventKey && $order->user?->email) {
                $addr = is_array($order->shipping_address) ? $order->shipping_address : [];
                $totalQty = (int) $order->items->sum('quantity');
                $statusLabel = ucwords(str_replace('_', ' ', $newStatus));

                // Customer variables STRICTLY omit all supplier info
                $vars = [
                    'customer_name' => (string) ($addr['full_name'] ?? $order->user->name),
                    'order_number' => (string) $order->order_number,
                    'status' => $statusLabel,
                    'status_comment' => (string) ($comment ?: "Order status changed to {$statusLabel}."),
                    'order_items' => $this->formatOrderItems($order, includePrices: true),
                    'total_quantity' => (string) $totalQty,
                    'order_total' => 'BDT ' . number_format((float) $order->total, 2),
                    'shipping_address' => $this->formatShippingAddress($addr),
                    'tracking_link' => $order->tracking_url,
                ];

                $this->queueEmail(
                    eventKey: $eventKey,
                    recipientType: 'customer',
                    recipientEmail: $order->user->email,
                    recipientName: $order->user->name,
                    variables: $vars,
                    actionUrl: $order->tracking_url,
                    dedupeKey: "{$eventKey}:{$order->id}:{$newStatus}",
                    relatedType: Order::class,
                    relatedId: $order->id,
                    allowPdf: $eventKey === 'customer.order_delivered'
                );
            }

            // If cancelled and assigned to a supplier, always read fresh supplier relation from DB to halt production
            if ($newStatus === 'cancelled') {
                $order->unsetRelation('supplier');
                $order->load('supplier.user');
            }
            if ($newStatus === 'cancelled' && $order->supplier && $order->supplier->user?->email) {
                $totalQty = (int) $order->items->sum('quantity');
                $this->queueEmail(
                    eventKey: 'supplier.order_cancelled',
                    recipientType: 'supplier',
                    recipientEmail: $order->supplier->user->email,
                    recipientName: $order->supplier->company_name,
                    variables: [
                        'supplier_name' => (string) $order->supplier->company_name,
                        'order_number' => (string) $order->order_number,
                        'total_quantity' => (string) $totalQty,
                        'status_comment' => (string) ($comment ?: 'Cancelled by administrator.'),
                        'supplier_order_url' => route('supplier.portal'),
                    ],
                    actionUrl: route('supplier.portal'),
                    dedupeKey: "supplier.order_cancelled:{$order->id}:{$order->supplier->id}",
                    relatedType: Order::class,
                    relatedId: $order->id
                );
            }
        } catch (\Throwable $e) {
            Log::warning('Email notifyCustomerOrderStatus failed: ' . $e->getMessage());
        }
    }

    /* ==================== CORE DISPATCHERS ==================== */

    public function dispatchToAdmins(
        string $eventKey,
        array $variables,
        ?string $actionUrl = null,
        ?string $dedupePrefix = null,
        ?string $relatedType = null,
        ?int $relatedId = null,
        bool $allowPdf = false
    ): int {
        $rule = EmailEventRule::where('event_key', $eventKey)->first();
        if (!$rule || !$rule->is_enabled) {
            return 0;
        }

        $recipients = [];
        $adminIds = is_array($rule->admin_recipient_ids) ? $rule->admin_recipient_ids : [];
        if (!empty($adminIds)) {
            foreach (User::whereIn('id', $adminIds)->get(['id', 'name', 'email']) as $u) {
                if (!empty($u->email)) {
                    $recipients[strtolower($u->email)] = ['email' => $u->email, 'name' => $u->name];
                }
            }
        } else {
            // Fallback to all active admins if none explicitly selected
            foreach (User::whereIn('role', ['admin', 'super_admin'])->get(['id', 'name', 'email']) as $u) {
                if (!empty($u->email)) {
                    $recipients[strtolower($u->email)] = ['email' => $u->email, 'name' => $u->name];
                }
            }
        }

        $extras = is_array($rule->extra_recipient_emails) ? $rule->extra_recipient_emails : [];
        foreach ($extras as $extraEmail) {
            $e = trim((string) $extraEmail);
            if ($e !== '' && filter_var($e, FILTER_VALIDATE_EMAIL)) {
                $recipients[strtolower($e)] = ['email' => $e, 'name' => 'Admin'];
            }
        }

        $count = 0;
        foreach ($recipients as $rcp) {
            $dedupe = $dedupePrefix ? "{$dedupePrefix}:" . md5(strtolower($rcp['email'])) : null;
            if ($this->queueEmail(
                eventKey: $eventKey,
                recipientType: 'admin',
                recipientEmail: $rcp['email'],
                recipientName: $rcp['name'],
                variables: $variables,
                actionUrl: $actionUrl,
                dedupeKey: $dedupe,
                relatedType: $relatedType,
                relatedId: $relatedId,
                allowPdf: $allowPdf
            )) {
                $count++;
            }
        }
        return $count;
    }

    public function queueEmail(
        string $eventKey,
        string $recipientType,
        string $recipientEmail,
        ?string $recipientName,
        array $variables,
        ?string $actionUrl = null,
        ?string $dedupeKey = null,
        ?string $relatedType = null,
        ?int $relatedId = null,
        bool $allowPdf = false,
        ?string $locale = null
    ): ?EmailLog {
        $settings = EmailSetting::current();
        if (!$settings->global_enabled && $eventKey !== 'admin.test_email') {
            return null;
        }

        $rule = EmailEventRule::where('event_key', $eventKey)->first();
        if ($eventKey !== 'admin.test_email' && (!$rule || !$rule->is_enabled)) {
            return null;
        }

        // Duplicate prevention via unique dedupe_key
        if (!empty($dedupeKey) && EmailLog::where('dedupe_key', $dedupeKey)->exists()) {
            return null;
        }

        $resolvedLocale = in_array($locale, ['en', 'bn'], true) ? $locale : ($settings->default_locale ?: 'en');
        $template = EmailTemplate::where('event_key', $eventKey)->where('locale', $resolvedLocale)->first()
            ?? EmailTemplate::where('event_key', $eventKey)->where('locale', 'en')->first();

        $allowed = is_array($template?->allowed_variables) ? $template->allowed_variables : [];
        $sanitizedVars = $this->renderer->sanitizeVariables($variables, $allowed, $recipientType);

        $subject = $template
            ? $this->renderer->renderFromTemplate($template, $sanitizedVars, $recipientType)['subject']
            : ($variables['subject'] ?? $eventKey);

        $shouldAttachPdf = $allowPdf
            && $settings->attach_invoice_pdf
            && ($rule?->attach_invoice_pdf ?? false)
            && $relatedType === Order::class
            && $relatedId;

        $log = EmailLog::create([
            'event_key' => $eventKey,
            'recipient_type' => $recipientType,
            'recipient_email' => $recipientEmail,
            'recipient_name' => $recipientName,
            'locale' => $resolvedLocale,
            'subject' => $subject,
            'status' => 'pending',
            'dedupe_key' => $dedupeKey,
            'attempts' => 0,
            'related_type' => $relatedType,
            'related_id' => $relatedId,
            'payload_variables' => $sanitizedVars,
            'action_url' => $actionUrl,
            'has_invoice_pdf' => (bool) $shouldAttachPdf,
        ]);

        SendNotificationEmailJob::dispatch($log->id);

        return $log;
    }

    public function resendLog(EmailLog $log): void
    {
        $log->update([
            'status' => 'pending',
            'error_message' => null,
        ]);
        SendNotificationEmailJob::dispatch($log->id);
    }

    /* ==================== HELPERS ==================== */

    private function mapStatusToCustomerEventKey(string $status): ?string
    {
        return match ($status) {
            'processing', 'production_started', 'in_production', 'fabric_sourcing', 'quality_check' => 'customer.order_processing',
            'supplier_assigned' => 'customer.order_assigned',
            'shipped', 'ready_for_dispatch' => 'customer.order_shipped',
            'delivered' => 'customer.order_delivered',
            'cancelled' => 'customer.order_cancelled',
            default => null,
        };
    }

    private function formatOrderItems(Order $order, bool $includePrices = true): string
    {
        $lines = [];
        foreach ($order->items as $item) {
            $name = $item->product?->name ?? 'Custom Merchandise';
            $qty = (int) $item->quantity;
            $meta = trim(implode(', ', array_filter([$item->size ? "Size {$item->size}" : null, $item->color ?: null])));
            $metaStr = $meta ? " ({$meta})" : '';
            if ($includePrices) {
                $unit = number_format((float) $item->unit_price, 2);
                $lineTotal = number_format((float) $item->total_price, 2);
                $lines[] = "- {$name}{$metaStr} x {$qty} @ BDT {$unit} = BDT {$lineTotal}";
            } else {
                $lines[] = "- {$name}{$metaStr} — Qty: {$qty} pcs";
            }
        }
        return !empty($lines) ? implode("\n", $lines) : '- Custom Order Item';
    }

    private function formatShippingAddress(array $addr): string
    {
        $parts = array_filter([
            $addr['full_name'] ?? null,
            $addr['phone'] ?? null,
            $addr['university'] ?? null,
            $addr['hall_or_hostel'] ?? null,
            $addr['city'] ?? null,
            $addr['delivery_zone'] ?? null,
        ]);
        return !empty($parts) ? implode("\n", $parts) : 'N/A';
    }
}
