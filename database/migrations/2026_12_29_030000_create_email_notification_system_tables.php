<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add unguessable tracking_token to orders (for secure customer email tracking links)
        if (!Schema::hasColumn('orders', 'tracking_token')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('tracking_token', 64)->nullable()->unique()->after('qr_code_url');
            });

            DB::table('orders')->whereNull('tracking_token')->orderBy('id')->chunkById(100, function ($orders) {
                foreach ($orders as $order) {
                    DB::table('orders')->where('id', $order->id)->update([
                        'tracking_token' => Str::random(48),
                    ]);
                }
            });
        }

        // 2. Global Email System Settings (encrypted SMTP/API credentials + branding + rules)
        Schema::create('email_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('global_enabled')->default(true);
            $table->string('default_locale', 5)->default('en'); // en | bn
            $table->string('login_alert_mode', 30)->default('new_device_ip'); // every_login | new_device_ip | daily_summary
            $table->boolean('attach_invoice_pdf')->default(true);
            $table->unsignedInteger('rate_limit_login_per_hour')->default(10);
            $table->unsignedInteger('rate_limit_register_per_hour')->default(20);

            // Branding
            $table->string('brand_name', 120)->default('CampusDrop');
            $table->string('brand_logo_url', 500)->nullable();
            $table->string('brand_primary_color', 20)->default('#7C3AED');
            $table->string('brand_accent_color', 20)->default('#06B6D4');
            $table->string('sender_name', 120)->default('CampusDrop');
            $table->string('sender_email', 190)->nullable();
            $table->string('reply_to_email', 190)->nullable();
            $table->string('footer_text_en', 500)->default('CampusDrop — Custom Campus Streetwear & Merch Production.');
            $table->string('footer_text_bn', 500)->default('CampusDrop — কাস্টম ক্যাম্পাস স্ট্রিটওয়্যার ও মার্চেন্ডাইজ প্রোডাকশন।');

            // Mailer & Encrypted Credentials
            $table->string('mail_driver', 30)->default('smtp'); // smtp | brevo | ses | resend | log
            $table->string('smtp_host', 190)->nullable();
            $table->unsignedInteger('smtp_port')->default(587);
            $table->string('smtp_encryption', 20)->default('tls'); // tls | ssl | none
            $table->text('smtp_username_encrypted')->nullable();
            $table->text('smtp_password_encrypted')->nullable();
            $table->text('api_key_encrypted')->nullable();
            $table->string('ses_region', 60)->nullable();
            $table->boolean('use_db_mailer_override')->default(false);

            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 3. Per-Event & Per-Recipient Rules
        Schema::create('email_event_rules', function (Blueprint $table) {
            $table->id();
            $table->string('event_key', 80)->unique();
            $table->string('recipient_type', 20); // admin | supplier | customer
            $table->string('label', 160);
            $table->string('description', 500)->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->boolean('attach_invoice_pdf')->default(false);
            $table->json('admin_recipient_ids')->nullable(); // Selected user IDs (admins)
            $table->json('extra_recipient_emails')->nullable(); // Additional custom admin emails
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // 4. Editable Email Templates (EN + BN)
        Schema::create('email_templates', function (Blueprint $table) {
            $table->id();
            $table->string('event_key', 80);
            $table->string('locale', 5)->default('en'); // en | bn
            $table->string('subject', 255);
            $table->string('heading', 255);
            $table->longText('body');
            $table->string('button_text', 120)->nullable();
            $table->string('footer', 500)->nullable();
            $table->json('allowed_variables');
            // Immutable default snapshot for "Restore Default"
            $table->string('default_subject', 255);
            $table->string('default_heading', 255);
            $table->longText('default_body');
            $table->string('default_button_text', 120)->nullable();
            $table->string('default_footer', 500)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['event_key', 'locale']);
        });

        // 5. Template Version History (for audit & one-click rollback)
        Schema::create('email_template_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('email_template_id')->constrained('email_templates')->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->string('subject', 255);
            $table->string('heading', 255);
            $table->longText('body');
            $table->string('button_text', 120)->nullable();
            $table->string('footer', 500)->nullable();
            $table->string('change_note', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 6. Email Delivery Logs (with deduplication, retry & manual resend)
        Schema::create('email_logs', function (Blueprint $table) {
            $table->id();
            $table->string('event_key', 80)->index();
            $table->string('recipient_type', 20)->index(); // admin | supplier | customer | test
            $table->string('recipient_email', 190)->index();
            $table->string('recipient_name', 160)->nullable();
            $table->string('locale', 5)->default('en');
            $table->string('subject', 255);
            $table->string('status', 20)->default('pending')->index(); // pending | sent | failed | skipped
            $table->string('dedupe_key', 190)->nullable()->unique();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('error_message')->nullable();
            $table->string('related_type', 120)->nullable();
            $table->unsignedBigInteger('related_id')->nullable();
            $table->json('payload_variables')->nullable(); // Sanitized (no passwords, no supplier info for customers)
            $table->string('action_url', 500)->nullable();
            $table->boolean('has_invoice_pdf')->default(false);
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['related_type', 'related_id']);
            $table->index(['status', 'created_at']);
        });

        // 7. Known User Login Devices / IPs (for login alert modes & daily summary)
        Schema::create('user_login_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('fingerprint', 64)->index(); // sha256(ip|user_agent)
            $table->string('ip_address', 64)->nullable();
            $table->string('device_summary', 255)->nullable();
            $table->string('location', 190)->nullable();
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->boolean('included_in_daily_summary')->default(false)->index();
            $table->timestamps();

            $table->unique(['user_id', 'fingerprint']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_login_devices');
        Schema::dropIfExists('email_logs');
        Schema::dropIfExists('email_template_versions');
        Schema::dropIfExists('email_templates');
        Schema::dropIfExists('email_event_rules');
        Schema::dropIfExists('email_settings');

        if (Schema::hasColumn('orders', 'tracking_token')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('tracking_token');
            });
        }
    }
};
