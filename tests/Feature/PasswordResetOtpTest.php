<?php

namespace Tests\Feature;

use App\Jobs\SendNotificationEmailJob;
use App\Jobs\SendPasswordResetOtpJob;
use App\Models\EmailLog;
use App\Models\EmailSetting;
use App\Models\PasswordResetOtp;
use App\Models\User;
use App\Services\PasswordResetOtpService;
use Database\Seeders\EmailSystemSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PasswordResetOtpTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EmailSystemSeeder::class);
        Queue::fake();
        Mail::fake();
        RateLimiter::clear('pw_reset:ip:127.0.0.1');
        RateLimiter::clear('pw_reset:captcha_ip:127.0.0.1');
        EmailSetting::current()->update([
            'global_enabled' => true,
            'reset_otp_expiry_minutes' => 5,
            'reset_otp_resend_delay_seconds' => 60,
            'reset_otp_max_attempts' => 5,
            'reset_otp_max_requests_per_hour' => 3,
            'reset_otp_captcha_threshold' => 10, // Keep high for focused non-CAPTCHA tests
        ]);
    }

    public function test_unregistered_email_returns_error_and_sends_nothing(): void
    {
        $res = $this->from(route('password.request'))->post(route('password.email'), [
            'email' => 'nobody_registered@campusdrop.test',
        ]);

        $res->assertRedirect(route('password.request'));
        $res->assertSessionHasErrors(['email' => 'This email is not registered.']);
        Queue::assertNothingPushed();
        $this->assertEquals(0, PasswordResetOtp::where('email', 'nobody_registered@campusdrop.test')->count());
    }

    public function test_correct_otp_resets_password_logs_out_other_sessions_and_sends_changed_email(): void
    {
        $user = User::factory()->create([
            'email' => 'reset_ok@campusdrop.test',
            'password' => Hash::make('OldPass123!'),
        ]);

        // Login page includes Forgot Password link
        $this->get(route('login'))->assertStatus(200)->assertSee('Forgot Password?');

        // Direct access to reset form without verified OTP session is blocked
        $this->get(route('password.reset.form'))->assertRedirect(route('password.request'));

        // Seed another active DB session to verify logoutOtherSessions
        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->insert([
                'id' => 'other_device_session_' . uniqid(),
                'user_id' => $user->id,
                'ip_address' => '10.0.0.5',
                'user_agent' => 'OtherDevice/1.0',
                'payload' => base64_encode('test'),
                'last_activity' => now()->timestamp,
            ]);
        }

        // Request OTP
        $reqRes = $this->post(route('password.email'), ['email' => $user->email]);
        $reqRes->assertRedirect(route('password.otp.form'));

        $plainOtp = null;
        Queue::assertPushed(SendPasswordResetOtpJob::class, function (SendPasswordResetOtpJob $job) use (&$plainOtp, $user) {
            $plainOtp = $job->plainOtp;
            return $job->recipientEmail === $user->email && preg_match('/^\d{6}$/', $job->plainOtp);
        });

        // OTP is stored hashed ONLY and never appears in EmailLog
        $otpRecord = PasswordResetOtp::where('email', $user->email)->firstOrFail();
        $this->assertNotEquals($plainOtp, $otpRecord->otp_hash);
        $this->assertTrue(Hash::check($plainOtp, $otpRecord->otp_hash));

        $otpLog = EmailLog::where('event_key', 'auth.password_reset_otp')->where('recipient_email', $user->email)->firstOrFail();
        $this->assertStringNotContainsString($plainOtp, json_encode($otpLog->toArray()));
        $this->assertEquals('******', $otpLog->payload_variables['otp']);

        // Ensure PasswordResetOtpMail actually instantiates and renders HTML + plain text cleanly (no Mailable::$locale conflict)
        $mailable = new \App\Mail\PasswordResetOtpMail($user->name, $plainOtp, 5, '127.0.0.1', 'en');
        $mailable->assertSeeInHtml($plainOtp);
        $mailable->assertSeeInText($plainOtp);

        // Verify OTP
        $verifyRes = $this->post(route('password.otp.verify'), ['otp' => $plainOtp]);
        $verifyRes->assertRedirect(route('password.reset.form'));
        $this->assertNotNull($otpRecord->fresh()->used_at);

        // Reset screen accessible now
        $this->get(route('password.reset.form'))->assertStatus(200)->assertSee('Set New Password');

        // Submit new password
        $resetRes = $this->post(route('password.reset.update'), [
            'password' => 'NewStrongPass99',
            'password_confirmation' => 'NewStrongPass99',
        ]);
        $resetRes->assertRedirect(route('login'));
        $resetRes->assertSessionHas('status');

        $this->assertTrue(Hash::check('NewStrongPass99', $user->fresh()->password));

        // Other DB sessions revoked
        if (Schema::hasTable('sessions')) {
            $this->assertEquals(0, DB::table('sessions')->where('user_id', $user->id)->count());
        }

        // "Password changed" email queued without password/OTP
        $changedLog = EmailLog::where('event_key', 'auth.password_changed')->where('recipient_email', $user->email)->first();
        $this->assertNotNull($changedLog);
        $this->assertStringNotContainsString('NewStrongPass99', json_encode($changedLog->toArray()));
        $this->assertStringNotContainsString($plainOtp, json_encode($changedLog->toArray()));
        Queue::assertPushed(SendNotificationEmailJob::class, fn ($j) => $j->emailLogId === $changedLog->id);

        // Verified session is cleared after reset
        $this->get(route('password.reset.form'))->assertRedirect(route('password.request'));
    }

    public function test_wrong_otp_locks_out_after_five_attempts(): void
    {
        $user = User::factory()->create(['email' => 'wrong_otp@campusdrop.test']);
        $this->post(route('password.email'), ['email' => $user->email])->assertRedirect(route('password.otp.form'));

        for ($i = 1; $i <= 4; $i++) {
            $res = $this->from(route('password.otp.form'))->post(route('password.otp.verify'), ['otp' => '000001']);
            $res->assertRedirect(route('password.otp.form'));
            $res->assertSessionHasErrors('otp');
        }

        // 5th wrong attempt invalidates the OTP
        $res5 = $this->from(route('password.otp.form'))->post(route('password.otp.verify'), ['otp' => '000001']);
        $res5->assertSessionHasErrors(['otp' => 'Incorrect OTP. Maximum attempts reached — please request a new OTP.']);
        $this->assertNotNull(PasswordResetOtp::where('email', $user->email)->first()->used_at);
    }

    public function test_expired_otp_is_rejected(): void
    {
        $user = User::factory()->create(['email' => 'expired_otp@campusdrop.test']);
        $plainOtp = '654321';
        PasswordResetOtp::create([
            'user_id' => $user->id,
            'email' => $user->email,
            'otp_hash' => Hash::make($plainOtp),
            'expires_at' => now()->subMinute(),
            'attempts' => 0,
            'last_sent_at' => now()->subMinutes(6),
        ]);

        $res = $this->withSession([PasswordResetOtpService::SESSION_PENDING_EMAIL => $user->email])
            ->from(route('password.otp.form'))
            ->post(route('password.otp.verify'), ['otp' => $plainOtp]);

        $res->assertSessionHasErrors(['otp' => 'This OTP has expired. Please request a new OTP.']);
    }

    public function test_reused_otp_and_resend_cooldown_cancel_old_otp(): void
    {
        $user = User::factory()->create(['email' => 'reuse_otp@campusdrop.test']);
        $this->post(route('password.email'), ['email' => $user->email]);

        $firstOtp = null;
        Queue::assertPushed(SendPasswordResetOtpJob::class, function ($job) use (&$firstOtp) {
            $firstOtp = $job->plainOtp;
            return true;
        });

        // Immediate resend blocked by 60s cooldown
        $coolRes = $this->from(route('password.otp.form'))->post(route('password.otp.resend'));
        $coolRes->assertSessionHasErrors('otp');

        $firstRecord = PasswordResetOtp::where('email', $user->email)->firstOrFail();

        // Advance last_sent_at past 60s and resend — cancels old OTP
        $firstRecord->update(['last_sent_at' => now()->subSeconds(65)]);
        $this->post(route('password.otp.resend'))->assertSessionHas('status');

        // Old OTP record is explicitly marked used/cancelled and rejected against the new OTP
        $this->assertNotNull($firstRecord->fresh()->used_at);
        $oldVerify = $this->from(route('password.otp.form'))->post(route('password.otp.verify'), ['otp' => $firstOtp]);
        $oldVerify->assertSessionHasErrors('otp');

        // Get latest OTP, verify once, then attempt reuse
        $secondOtp = null;
        Queue::assertPushed(SendPasswordResetOtpJob::class, function ($job) use (&$secondOtp, $firstOtp) {
            if ($job->plainOtp !== $firstOtp) {
                $secondOtp = $job->plainOtp;
                return true;
            }
            return false;
        });

        $this->post(route('password.otp.verify'), ['otp' => $secondOtp])->assertRedirect(route('password.reset.form'));
        $reuseRes = $this->from(route('password.otp.form'))->post(route('password.otp.verify'), ['otp' => $secondOtp]);
        $reuseRes->assertSessionHasErrors(['otp' => 'This OTP has already been used or cancelled. Please request a new OTP.']);
    }

    public function test_email_hourly_rate_limit_and_captcha_threshold(): void
    {
        $user = User::factory()->create(['email' => 'rate_otp@campusdrop.test']);
        RateLimiter::clear('pw_reset:email:' . $user->email);

        for ($i = 1; $i <= 3; $i++) {
            $this->post(route('password.email'), ['email' => $user->email])->assertRedirect(route('password.otp.form'));
        }

        // 4th request within 1 hour blocked
        $res4 = $this->from(route('password.request'))->post(route('password.email'), ['email' => $user->email]);
        $res4->assertSessionHasErrors('email');
        $this->assertStringContainsString('Maximum OTP requests', session('errors')->first('email'));

        // CAPTCHA required once threshold reached
        EmailSetting::current()->update(['reset_otp_captcha_threshold' => 1]);
        $capRes = $this->from(route('password.request'))->post(route('password.email'), ['email' => $user->email]);
        $capRes->assertSessionHasErrors('captcha');

        // Valid custom ImageCaptchaService code passes (case-insensitively) and is single-use
        RateLimiter::clear('pw_reset:email:' . $user->email);
        $okCap = $this->withSession(['cd_captcha_hash' => Hash::make('ab23c')])
            ->post(route('password.email'), [
                'email' => $user->email,
                'captcha' => 'AB23C',
            ]);
        $okCap->assertSessionHasNoErrors();
        $okCap->assertRedirect(route('password.otp.form'));

        // Reusing the same consumed CAPTCHA fails
        $badCap = $this->from(route('password.request'))->post(route('password.email'), [
            'email' => $user->email,
            'captcha' => 'AB23C',
        ]);
        $badCap->assertSessionHasErrors('captcha');
    }

    public function test_admin_can_update_otp_settings_and_cannot_resend_redacted_otp_log(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route('admin.email-settings.general'), [
            'global_enabled' => 1,
            'default_locale' => 'en',
            'login_alert_mode' => 'new_device_ip',
            'rate_limit_login_per_hour' => 10,
            'rate_limit_register_per_hour' => 20,
            'reset_otp_expiry_minutes' => 7,
            'reset_otp_resend_delay_seconds' => 90,
            'reset_otp_max_attempts' => 4,
            'reset_otp_max_requests_per_hour' => 5,
            'reset_otp_captcha_threshold' => 3,
        ])->assertRedirect();

        $s = EmailSetting::current()->fresh();
        $this->assertEquals(7, $s->reset_otp_expiry_minutes);
        $this->assertEquals(90, $s->reset_otp_resend_delay_seconds);
        $this->assertEquals(4, $s->reset_otp_max_attempts);
        $this->assertEquals(5, $s->reset_otp_max_requests_per_hour);
        $this->assertEquals(3, $s->reset_otp_captcha_threshold);

        $otpLog = EmailLog::create([
            'event_key' => 'auth.password_reset_otp',
            'recipient_type' => 'customer',
            'recipient_email' => 'secret@campusdrop.test',
            'locale' => 'en',
            'subject' => 'Password Reset OTP',
            'status' => 'failed',
            'payload_variables' => ['otp' => '******'],
        ]);

        $this->actingAs($admin)->post(route('admin.email-settings.logs.resend', $otpLog->id))
            ->assertRedirect()
            ->assertSessionHas('error');
    }
}
