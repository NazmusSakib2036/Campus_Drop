<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('password_reset_otps')) {
            Schema::create('password_reset_otps', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
                $table->string('email', 190)->index();
                $table->string('otp_hash', 255); // Only bcrypt hash stored — NEVER plain OTP
                $table->timestamp('expires_at')->index();
                $table->unsignedSmallInteger('attempts')->default(0);
                $table->timestamp('used_at')->nullable()->index();
                $table->timestamp('last_sent_at')->nullable();
                $table->string('request_ip', 64)->nullable();
                $table->string('user_agent', 500)->nullable();
                $table->timestamps();

                $table->index(['email', 'used_at', 'expires_at']);
            });
        }

        if (Schema::hasTable('email_settings')) {
            Schema::table('email_settings', function (Blueprint $table) {
                if (!Schema::hasColumn('email_settings', 'reset_otp_expiry_minutes')) {
                    $table->unsignedSmallInteger('reset_otp_expiry_minutes')->default(5)->after('rate_limit_register_per_hour');
                }
                if (!Schema::hasColumn('email_settings', 'reset_otp_resend_delay_seconds')) {
                    $table->unsignedSmallInteger('reset_otp_resend_delay_seconds')->default(60)->after('reset_otp_expiry_minutes');
                }
                if (!Schema::hasColumn('email_settings', 'reset_otp_max_attempts')) {
                    $table->unsignedSmallInteger('reset_otp_max_attempts')->default(5)->after('reset_otp_resend_delay_seconds');
                }
                if (!Schema::hasColumn('email_settings', 'reset_otp_max_requests_per_hour')) {
                    $table->unsignedSmallInteger('reset_otp_max_requests_per_hour')->default(3)->after('reset_otp_max_attempts');
                }
                if (!Schema::hasColumn('email_settings', 'reset_otp_captcha_threshold')) {
                    $table->unsignedSmallInteger('reset_otp_captcha_threshold')->default(2)->after('reset_otp_max_requests_per_hour');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('email_settings')) {
            Schema::table('email_settings', function (Blueprint $table) {
                $cols = [
                    'reset_otp_expiry_minutes',
                    'reset_otp_resend_delay_seconds',
                    'reset_otp_max_attempts',
                    'reset_otp_max_requests_per_hour',
                    'reset_otp_captcha_threshold',
                ];
                foreach ($cols as $col) {
                    if (Schema::hasColumn('email_settings', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        Schema::dropIfExists('password_reset_otps');
    }
};
