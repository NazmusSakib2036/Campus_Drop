<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use DatabaseTransactions;

    public function test_only_super_admin_can_access_activity_logs(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $superAdmin = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);

        $this->actingAs($customer)->get(route('admin.logs'))->assertStatus(403);
        $this->actingAs($admin)->get(route('admin.logs'))->assertStatus(403);

        ActivityLogger::log('auth', 'auth.login', 'Super admin login audit check.', 'success', $superAdmin->id, ['password' => 'secret123']);

        $res = $this->actingAs($superAdmin)->get(route('admin.logs'));
        $res->assertStatus(200)
            ->assertSee('System Activity', false)
            ->assertSee('auth.login', false)
            ->assertSee('Super admin login audit check.', false);

        // Sensitive metadata must be redacted
        $saved = ActivityLog::latest('id')->first();
        $this->assertEquals('[REDACTED]', $saved->meta['password'] ?? null);
    }

    public function test_login_and_otp_actions_create_activity_logs(): void
    {
        $user = User::factory()->create([
            'email' => 'loguser-' . uniqid() . '@example.com',
            'password' => Hash::make('ValidPass123'),
            'role' => 'customer',
            'status' => 'active',
        ]);

        $this->withSession(['cd_captcha_hash' => Hash::make('abcde')])
            ->post(route('login.post'), [
                'email' => $user->email,
                'password' => 'WrongPass',
                'captcha' => 'ABCDE',
            ]);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'category' => 'auth',
            'action' => 'auth.login_failed',
        ]);

        $this->withSession(['cd_captcha_hash' => Hash::make('abcde')])
            ->post(route('login.post'), [
                'email' => $user->email,
                'password' => 'ValidPass123',
                'captcha' => 'abcde',
            ])
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'category' => 'auth',
            'action' => 'auth.login',
        ]);
    }

    public function test_super_admin_can_export_logs_csv_and_filter(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        ActivityLogger::log('otp', 'otp.sent', 'OTP email sent test entry.', 'info', $superAdmin->id);

        $this->actingAs($superAdmin)
            ->get(route('admin.logs', ['category' => 'otp']))
            ->assertStatus(200)
            ->assertSee('otp.sent', false);

        $csvRes = $this->actingAs($superAdmin)->get(route('admin.logs.export', ['category' => 'otp']));
        $csvRes->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $csvRes->headers->get('Content-Type'));
    }
}
