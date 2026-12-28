<?php

namespace Tests\Feature;

use App\Jobs\SendNotificationEmailJob;
use App\Models\EmailEventRule;
use App\Models\EmailLog;
use App\Models\EmailSetting;
use App\Models\EmailTemplate;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Email\EmailNotificationService;
use App\Services\Email\OrderInvoicePdfService;
use App\Services\Email\TemplateRenderer;
use Database\Seeders\EmailSystemSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class EmailNotificationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EmailSystemSeeder::class);
        Queue::fake();
        Mail::fake();
    }

    public function test_admin_receives_registration_email_without_password(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin', 'email' => 'sec_admin@campusdrop.test']);
        EmailEventRule::where('event_key', 'admin.user_registered')->update([
            'is_enabled' => true,
            'admin_recipient_ids' => [$admin->id],
        ]);

        $newUser = User::factory()->create([
            'name' => 'Test Student',
            'email' => 'newstudent@campusdrop.test',
            'phone' => '01799000111',
            'role' => 'customer',
        ]);

        $req = Request::create('/register', 'POST', ['password' => 'SuperSecret123!'], [], [], [
            'REMOTE_ADDR' => '103.120.44.10',
            'HTTP_USER_AGENT' => 'Mozilla/5.0 (Windows NT 10.0) Chrome/126.0 Safari/537.36',
        ]);

        app(EmailNotificationService::class)->notifyAdminUserRegistered($newUser, $req);

        $log = EmailLog::where('event_key', 'admin.user_registered')
            ->where('recipient_email', $admin->email)
            ->first();

        $this->assertNotNull($log);
        $this->assertEquals('103.120.44.10', $log->payload_variables['ip_address']);
        $this->assertStringContainsString('Chrome on Windows', $log->payload_variables['device_info']);
        $this->assertStringNotContainsString('SuperSecret123!', json_encode($log->payload_variables));
        Queue::assertPushed(SendNotificationEmailJob::class, fn ($j) => $j->emailLogId === $log->id);
    }

    public function test_login_alert_modes_new_device_and_daily_summary(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'email' => 'login_admin@campusdrop.test']);
        $user = User::factory()->create(['role' => 'customer']);
        EmailEventRule::where('event_key', 'admin.user_login')->update(['is_enabled' => true, 'admin_recipient_ids' => [$admin->id]]);
        EmailEventRule::where('event_key', 'admin.login_daily_summary')->update(['is_enabled' => true, 'admin_recipient_ids' => [$admin->id]]);

        EmailSetting::current()->update(['global_enabled' => true, 'login_alert_mode' => 'new_device_ip']);
        $req = Request::create('/login', 'POST', [], [], [], [
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_USER_AGENT' => 'Mozilla/5.0 (Linux; Android 14) Chrome/125.0 Mobile',
        ]);

        $svc = app(EmailNotificationService::class);
        $svc->notifyAdminUserLogin($user, $req); // New device -> alert sent
        $this->assertEquals(1, EmailLog::where('event_key', 'admin.user_login')->where('recipient_email', $admin->email)->count());

        $svc->notifyAdminUserLogin($user, $req); // Same device -> suppressed
        $this->assertEquals(1, EmailLog::where('event_key', 'admin.user_login')->where('recipient_email', $admin->email)->count());

        // Daily summary mode queues digest via artisan command
        EmailSetting::current()->update(['login_alert_mode' => 'daily_summary']);
        $this->artisan('email:send-login-summary')->assertExitCode(0);
        $this->assertEquals(1, EmailLog::where('event_key', 'admin.login_daily_summary')->where('recipient_email', $admin->email)->count());
    }

    public function test_new_order_sends_admin_and_customer_emails_with_deduplication_and_zero_supplier_leak(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin', 'email' => 'ord_admin@campusdrop.test']);
        $customer = User::factory()->create(['role' => 'customer', 'name' => 'Rahim <script>alert(1)</script>', 'email' => 'cust_ord@campusdrop.test']);
        $product = Product::firstOrFail();

        EmailEventRule::where('event_key', 'admin.order_created')->update(['is_enabled' => true, 'admin_recipient_ids' => [$admin->id]]);
        EmailEventRule::where('event_key', 'customer.order_confirmation')->update(['is_enabled' => true]);

        $order = Order::create([
            'order_number' => 'CD-TEST-' . uniqid(),
            'user_id' => $customer->id,
            'order_type' => 'bulk',
            'status' => 'pending_confirmation',
            'subtotal' => 7056,
            'discount' => 0,
            'shipping_fee' => 0,
            'tax' => 0,
            'total' => 7056,
            'payment_status' => 'unpaid',
            'payment_method' => 'cod',
            'shipping_address' => [
                'full_name' => $customer->name,
                'phone' => '01700000000',
                'hall_or_hostel' => 'NUB Uttara',
                'city' => 'Dhaka',
            ],
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'size' => 'L',
            'color' => '#0F172A',
            'quantity' => 20,
            'unit_price' => 352.80,
            'total_price' => 7056.00,
        ]);

        $this->assertNotEmpty($order->tracking_token);
        $this->assertGreaterThanOrEqual(48, strlen($order->tracking_token));

        $svc = app(EmailNotificationService::class);
        $svc->notifyOrderCreated($order);
        $svc->notifyOrderCreated($order); // Duplicate call MUST be blocked

        $this->assertEquals(1, EmailLog::where('event_key', 'admin.order_created')->where('related_id', $order->id)->count());
        $custLog = EmailLog::where('event_key', 'customer.order_confirmation')->where('related_id', $order->id)->first();
        $this->assertNotNull($custLog);
        $this->assertEquals($customer->email, $custLog->recipient_email);
        $this->assertStringContainsString('/track/' . $order->tracking_token, (string) $custLog->action_url);

        // Verify XSS escaping in TemplateRenderer
        $tpl = EmailTemplate::where('event_key', 'customer.order_confirmation')->where('locale', 'en')->firstOrFail();
        $rendered = app(TemplateRenderer::class)->renderFromTemplate($tpl, array_merge($custLog->payload_variables, [
            'supplier_name' => 'TOP SECRET FACTORY LTD',
        ]), 'customer');
        $this->assertStringNotContainsString('<script>', $rendered['body_html']);
        $this->assertStringContainsString('&lt;script&gt;', $rendered['body_html']);
        $this->assertStringNotContainsString('TOP SECRET FACTORY LTD', $rendered['body_html']);

        // PDF invoice generator outputs valid PDF binary with zero supplier info
        $pdf = app(OrderInvoicePdfService::class)->generate($order);
        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringContainsString($order->order_number, $pdf);
    }

    public function test_supplier_assign_reassign_cancel_and_customer_status_emails(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'email' => 'c_sup@campusdrop.test']);
        $supUser1 = User::factory()->create(['role' => 'supplier', 'email' => 'sup1@campusdrop.test']);
        $supUser2 = User::factory()->create(['role' => 'supplier', 'email' => 'sup2@campusdrop.test']);
        $supplier1 = Supplier::create(['user_id' => $supUser1->id, 'company_name' => 'Secret Mill One', 'slug' => 'secret-mill-one-' . uniqid(), 'is_verified' => true]);
        $supplier2 = Supplier::create(['user_id' => $supUser2->id, 'company_name' => 'Secret Mill Two', 'slug' => 'secret-mill-two-' . uniqid(), 'is_verified' => true]);
        $product = Product::firstOrFail();

        $order = Order::create([
            'order_number' => 'CD-SUP-' . uniqid(),
            'user_id' => $customer->id,
            'order_type' => 'bulk',
            'status' => 'pending_confirmation',
            'subtotal' => 4000,
            'discount' => 0,
            'shipping_fee' => 0,
            'tax' => 0,
            'total' => 4000,
            'payment_status' => 'unpaid',
            'payment_method' => 'cod',
            'shipping_address' => ['full_name' => 'Student Buyer', 'phone' => '01711111111', 'city' => 'Dhaka'],
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'size' => 'M',
            'color' => '#0F172A',
            'quantity' => 20,
            'unit_price' => 200,
            'total_price' => 4000,
        ]);

        $svc = app(EmailNotificationService::class);

        // Assign Supplier 1
        $svc->notifySupplierAssigned($order, $supplier1, null);
        $s1Log = EmailLog::where('event_key', 'supplier.order_assigned')->where('recipient_email', $supUser1->email)->first();
        $this->assertNotNull($s1Log);
        $this->assertArrayNotHasKey('order_total', $s1Log->payload_variables); // Fulfillment only!

        $custAssigned = EmailLog::where('event_key', 'customer.order_assigned')->where('related_id', $order->id)->first();
        $this->assertNotNull($custAssigned);
        $this->assertStringNotContainsString('Secret Mill One', json_encode($custAssigned->payload_variables));

        // Reassign to Supplier 2
        $order->update(['supplier_id' => $supplier2->id]);
        $svc->notifySupplierAssigned($order, $supplier2, $supplier1->id);
        $this->assertNotNull(EmailLog::where('event_key', 'supplier.order_reassigned')->where('recipient_email', $supUser1->email)->first());
        $this->assertNotNull(EmailLog::where('event_key', 'supplier.order_assigned')->where('recipient_email', $supUser2->email)->first());

        // Shipped, Delivered, Cancelled
        $svc->notifyCustomerOrderStatus($order, 'production_started', 'Cutting fabric.');
        $svc->notifyCustomerOrderStatus($order, 'shipped', 'Sent via courier.');
        $svc->notifyCustomerOrderStatus($order, 'delivered', 'Delivered.');
        $svc->notifyCustomerOrderStatus($order, 'cancelled', 'Out of stock.');

        $this->assertNotNull(EmailLog::where('event_key', 'customer.order_processing')->where('related_id', $order->id)->first());
        $this->assertNotNull(EmailLog::where('event_key', 'customer.order_shipped')->where('related_id', $order->id)->first());
        $this->assertNotNull(EmailLog::where('event_key', 'customer.order_delivered')->where('related_id', $order->id)->first());
        $this->assertNotNull(EmailLog::where('event_key', 'customer.order_cancelled')->where('related_id', $order->id)->first());
        $this->assertNotNull(EmailLog::where('event_key', 'supplier.order_cancelled')->where('recipient_email', $supUser2->email)->first());

        // Secure public tracking page hides supplier name and rejects bad tokens
        $this->get('/track/bad-short')->assertStatus(404);
        $trackRes = $this->get('/track/' . $order->tracking_token);
        $trackRes->assertStatus(200);
        $trackRes->assertSee($order->order_number);
        $trackRes->assertDontSee('Secret Mill Two');
    }

    public function test_admin_email_settings_authorization_encryption_and_template_versioning(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $admin = User::factory()->create(['role' => 'admin']);

        // Customer blocked
        $this->actingAs($customer)->get(route('admin.email-settings'))->assertStatus(403);

        // Admin can view Email Settings
        $this->actingAs($admin)->get(route('admin.email-settings'))->assertStatus(200)->assertSee('Email Notification System');

        // Encrypt SMTP password & never expose plaintext
        $this->actingAs($admin)->post(route('admin.email-settings.smtp'), [
            'brand_name' => 'CampusDrop',
            'brand_primary_color' => '#7C3AED',
            'brand_accent_color' => '#06B6D4',
            'sender_name' => 'CampusDrop',
            'sender_email' => 'noreply@campusdrop.test',
            'reply_to_email' => 'support@campusdrop.test',
            'mail_driver' => 'smtp',
            'smtp_host' => 'smtp.example.com',
            'smtp_port' => 587,
            'smtp_encryption' => 'tls',
            'smtp_password' => 'UltraSecretSMTPPassword!',
        ])->assertRedirect();

        $settings = EmailSetting::current()->fresh();
        $this->assertNotEquals('UltraSecretSMTPPassword!', $settings->getRawOriginal('smtp_password_encrypted'));
        $this->assertEquals('UltraSecretSMTPPassword!', Crypt::decryptString($settings->getRawOriginal('smtp_password_encrypted')));

        // Template update creates version snapshot & supports restore default + rollback
        $tpl = EmailTemplate::where('event_key', 'customer.order_confirmation')->where('locale', 'en')->firstOrFail();
        $originalSubject = $tpl->subject;
        $this->actingAs($admin)->post(route('admin.email-settings.templates.update', $tpl->id), [
            'subject' => 'Custom Subject #{order_number}',
            'heading' => 'Updated Heading',
            'body' => 'Hello {customer_name}',
            'button_text' => 'Track Now',
            'footer' => 'Custom Footer',
            'change_note' => 'Brand refresh',
        ])->assertRedirect();

        $tpl->refresh();
        $this->assertEquals('Custom Subject #{order_number}', $tpl->subject);
        $this->assertGreaterThanOrEqual(2, $tpl->versions()->count());

        $this->actingAs($admin)->post(route('admin.email-settings.templates.restore', $tpl->id))->assertRedirect();
        $this->assertEquals($originalSubject, $tpl->fresh()->subject);

        // Live preview endpoint returns rendered HTML
        $prevRes = $this->actingAs($admin)->postJson(route('admin.email-settings.preview'), [
            'event_key' => 'customer.order_confirmation',
            'subject' => 'Preview #{order_number}',
            'heading' => 'Hi {customer_name}',
            'body' => 'Order {order_total}',
            'button_text' => 'Track Order',
            'footer' => 'Footer',
        ]);
        $prevRes->assertStatus(200)->assertJson(['success' => true]);
        $this->assertStringContainsString('CD-261229-AB12C', $prevRes->json('subject'));

        // Manual resend queues failed log again
        $failedLog = EmailLog::create([
            'event_key' => 'customer.order_confirmation',
            'recipient_type' => 'customer',
            'recipient_email' => 'retry@campusdrop.test',
            'locale' => 'en',
            'subject' => 'Retry Test',
            'status' => 'failed',
            'error_message' => 'SMTP timeout',
        ]);
        $this->actingAs($admin)->post(route('admin.email-settings.logs.resend', $failedLog->id))->assertRedirect();
        $this->assertEquals('pending', $failedLog->fresh()->status);
        Queue::assertPushed(SendNotificationEmailJob::class, fn ($j) => $j->emailLogId === $failedLog->id);

        // Quick Send Test Email works without event_key field
        $this->actingAs($admin)->post(route('admin.email-settings.test'), [
            'test_email' => 'qa@campusdrop.test',
            'locale' => 'en',
        ])->assertRedirect();
        $testLog = EmailLog::where('event_key', 'admin.test_email')->where('recipient_email', 'qa@campusdrop.test')->first();
        $this->assertNotNull($testLog);
        $this->assertEquals('CampusDrop Email System Test', $testLog->subject);

        // Deliverability check: multipart text/plain + HTML and localhost logo/links stripped
        $mailable = new \App\Mail\CampusNotificationMail(
            renderedSubject: 'Test Deliverability',
            renderedHeading: 'Order Update',
            renderedBodyHtml: 'Hello Rahim',
            renderedBodyText: 'Hello Rahim',
            renderedButtonText: 'Open Admin',
            actionUrl: 'http://127.0.0.1:8000/admin-panel/email-settings',
            renderedFooterHtml: 'CampusDrop',
            branding: ['brand_name' => 'CampusDrop', 'logo_url' => 'http://127.0.0.1:8000/images/logo.png']
        );
        $mailable->assertSeeInText('Hello Rahim');
        $mailable->assertDontSeeInHtml('127.0.0.1');
        $mailable->assertDontSeeInText('127.0.0.1');
    }
}
