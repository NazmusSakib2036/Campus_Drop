<?php

namespace Tests\Feature;

use App\Mail\EmailVerificationCodeMail;
use App\Models\EmailVerificationCode;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class AuthSecurityTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('test@example.com|127.0.0.1');
        RateLimiter::clear('ratelimit@example.com|127.0.0.1');
    }

    private function seedCaptcha(string $answer = 'AB3CD'): void
    {
        $this->withSession([
            'cd_captcha_hash' => Hash::make(strtolower($answer)),
        ]);
    }

    public function test_login_and_register_views_have_captcha_google_and_no_demo_credentials(): void
    {
        $loginRes = $this->get(route('login'));
        $loginRes->assertStatus(200)
            ->assertSee('Continue with Google', false)
            ->assertSee('auth/captcha-image', false)
            ->assertDontSee('admin@campusdrop.com', false)
            ->assertDontSee('password123', false);

        $regRes = $this->get(route('register'));
        $regRes->assertStatus(200)
            ->assertSee('Continue with Google', false)
            ->assertSee('auth/captcha-image', false)
            ->assertSee('Customer / Student', false)
            ->assertSee('Supplier / Manufacturer', false)
            ->assertDontSee('value="club_rep"', false)
            ->assertDontSee('value="designer"', false)
            ->assertDontSee('value="super_admin"', false)
            ->assertDontSee('name="student_id"', false)
            ->assertSee('NUB — Northern University Bangladesh', false);

        // NUB must appear before BUET/DU/NSU/BRACU in the University dropdown
        $regHtml = $regRes->getContent();
        $nubPos = strpos($regHtml, 'NUB — Northern University Bangladesh');
        $buetPos = strpos($regHtml, 'BUET —');
        $this->assertNotFalse($nubPos);
        $this->assertTrue($buetPos === false || $nubPos < $buetPos, 'NUB should be listed first in the university dropdown.');
    }

    public function test_register_rejects_disallowed_roles_and_auto_creates_supplier_profile(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        $this->seedCaptcha('AB12C');
        $this->post(route('register.post'), [
            'name' => 'Hacker',
            'email' => 'hack-' . uniqid() . '@example.com',
            'role' => 'super_admin',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
            'captcha' => 'ab12c',
        ])->assertSessionHasErrors('role');

        $this->seedCaptcha('DE34F');
        $this->post(route('register.post'), [
            'name' => 'Disallowed Club',
            'email' => 'club-' . uniqid() . '@example.com',
            'role' => 'club_rep',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
            'captcha' => 'de34f',
        ])->assertSessionHasErrors('role');

        $this->seedCaptcha('GH56J');
        $supplierEmail = 'sup-' . uniqid() . '@example.com';
        $this->post(route('register.post'), [
            'name' => 'Metro Knit',
            'email' => $supplierEmail,
            'role' => 'supplier',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
            'captcha' => 'gh56j',
        ])->assertRedirect(route('verification.code.notice'));

        $supUser = User::where('email', $supplierEmail)->firstOrFail();
        $this->assertSame('supplier', $supUser->role);
        $this->assertNotNull($supUser->supplier, 'Pending supplier profile should be auto-created.');
    }

    public function test_captcha_endpoint_returns_valid_png_with_no_cache_headers(): void
    {
        $res = $this->get(route('captcha.image'));
        $res->assertStatus(200)
            ->assertHeader('Content-Type', 'image/png');
        $this->assertStringContainsString('no-store', (string) $res->headers->get('Cache-Control'));
        $this->assertStringStartsWith("\x89PNG", $res->getContent());
    }

    public function test_register_sends_hashed_otp_and_blocks_unverified_users_until_verified(): void
    {
        Mail::fake();
        $this->seedCaptcha('Xy7Kp');

        // Case-insensitive captcha submission
        $regRes = $this->post(route('register.post'), [
            'name' => 'Test Student',
            'email' => 'otp-test-' . uniqid() . '@campusdrop.edu',
            'role' => 'customer',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
            'captcha' => 'xy7kp',
        ]);

        $regRes->assertRedirect(route('verification.code.notice'));

        $user = User::latest('id')->first();
        $this->assertNull($user->email_verified_at);

        $otp = EmailVerificationCode::where('user_id', $user->id)->first();
        $this->assertNotNull($otp);

        $sentCode = null;
        Mail::assertSent(EmailVerificationCodeMail::class, function ($mail) use (&$sentCode, $user) {
            $sentCode = $mail->code;
            return $mail->hasTo($user->email) && strlen($mail->code) === 6;
        });

        // Code is stored hashed (never plaintext)
        $this->assertNotEquals($sentCode, $otp->code_hash);
        $this->assertTrue(Hash::check($sentCode, $otp->code_hash));

        // Unverified user is blocked from protected pages
        $this->actingAs($user)
            ->get(route('customer.dashboard'))
            ->assertRedirect(route('verification.code.notice'));

        // Verify with wrong code increments attempts
        $this->actingAs($user)
            ->post(route('verification.code.verify'), ['code' => '000000'])
            ->assertSessionHasErrors('code');
        $this->assertEquals(1, $otp->fresh()->attempts);

        // Verify with correct code succeeds and deletes OTP
        $this->actingAs($user)
            ->post(route('verification.code.verify'), ['code' => $sentCode])
            ->assertRedirect(route('dashboard'));

        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertNull(EmailVerificationCode::where('user_id', $user->id)->first());

        // Verified user accesses protected page directly (no code required on later logins)
        $this->actingAs($user->fresh())
            ->get(route('customer.dashboard'))
            ->assertStatus(200);
    }

    public function test_otp_expiry_attempt_limit_and_resend_cooldown(): void
    {
        Mail::fake();

        $user = User::factory()->unverified()->create([
            'password' => Hash::make('SecretPass123'),
            'role' => 'customer',
            'status' => 'active',
        ]);

        // Cooldown enforced after sending
        EmailVerificationCode::create([
            'user_id' => $user->id,
            'code_hash' => Hash::make('123456'),
            'expires_at' => now()->addMinutes(10),
            'attempts' => 0,
            'last_sent_at' => now(),
        ]);

        $this->actingAs($user)
            ->post(route('verification.code.resend'))
            ->assertSessionHasErrors('code');

        // 5 wrong attempts invalidate the code
        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($user)
                ->post(route('verification.code.verify'), ['code' => '999999']);
        }
        $this->assertNull(EmailVerificationCode::where('user_id', $user->id)->first());

        // Expired code is rejected and deleted
        EmailVerificationCode::create([
            'user_id' => $user->id,
            'code_hash' => Hash::make('654321'),
            'expires_at' => now()->subMinute(),
            'attempts' => 0,
            'last_sent_at' => now()->subMinutes(5),
        ]);

        $this->actingAs($user->fresh())
            ->post(route('verification.code.verify'), ['code' => '654321'])
            ->assertSessionHasErrors('code');
        $this->assertNull(EmailVerificationCode::where('user_id', $user->id)->first());
    }

    public function test_captcha_is_single_use_and_login_is_rate_limited(): void
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('CorrectPass123'),
            'role' => 'customer',
            'status' => 'active',
        ]);

        // First attempt with wrong captcha consumes the hash
        $this->seedCaptcha('M9K2P');
        $this->post(route('login.post'), [
            'email' => 'test@example.com',
            'password' => 'CorrectPass123',
            'captcha' => 'WRONG',
        ])->assertSessionHasErrors('captcha');

        // Replaying the real answer fails because it was already consumed
        $this->post(route('login.post'), [
            'email' => 'test@example.com',
            'password' => 'CorrectPass123',
            'captcha' => 'm9k2p',
        ])->assertSessionHasErrors('captcha');

        // Exceed rate limit on repeated attempts
        for ($i = 0; $i < 5; $i++) {
            $this->seedCaptcha('ZZ88Q');
            $this->post(route('login.post'), [
                'email' => 'ratelimit@example.com',
                'password' => 'WrongPass',
                'captcha' => 'zz88q',
            ]);
        }

        $this->seedCaptcha('ZZ88Q');
        $this->post(route('login.post'), [
            'email' => 'ratelimit@example.com',
            'password' => 'WrongPass',
            'captcha' => 'zz88q',
        ])->assertSessionHasErrors('email');
    }

    public function test_google_oauth_creates_new_user_links_verified_and_resets_password_on_unverified(): void
    {
        // 1. New Google user
        $newSocialUser = Mockery::mock(SocialiteUser::class);
        $newSocialUser->shouldReceive('getId')->andReturn('gid-new-' . uniqid());
        $newSocialUser->shouldReceive('getEmail')->andReturn('newgoogle-' . uniqid() . '@gmail.com');
        $newSocialUser->shouldReceive('getName')->andReturn('New Google User');
        $newSocialUser->shouldReceive('getAvatar')->andReturn('https://example.com/avatar.png');

        $driver1 = Mockery::mock();
        $driver1->shouldReceive('redirectUrl')->andReturnSelf();
        $driver1->shouldReceive('user')->once()->andReturn($newSocialUser);

        $unverified = User::factory()->unverified()->create([
            'email' => 'prehijack-' . uniqid() . '@gmail.com',
            'password' => Hash::make('AttackerPass123'),
            'role' => 'customer',
            'status' => 'active',
        ]);
        $socialForUnverified = Mockery::mock(SocialiteUser::class);
        $socialForUnverified->shouldReceive('getId')->andReturn('gid-unv-' . uniqid());
        $socialForUnverified->shouldReceive('getEmail')->andReturn($unverified->email);
        $socialForUnverified->shouldReceive('getName')->andReturn('Real Owner');
        $socialForUnverified->shouldReceive('getAvatar')->andReturn(null);
        $driver2 = Mockery::mock();
        $driver2->shouldReceive('redirectUrl')->andReturnSelf();
        $driver2->shouldReceive('user')->once()->andReturn($socialForUnverified);

        $verified = User::factory()->create([
            'email' => 'verified-' . uniqid() . '@gmail.com',
            'password' => Hash::make('OwnerPass123'),
            'role' => 'customer',
            'status' => 'active',
        ]);
        $origHash = $verified->password;
        $socialForVerified = Mockery::mock(SocialiteUser::class);
        $socialForVerified->shouldReceive('getId')->andReturn('gid-ver-' . uniqid());
        $socialForVerified->shouldReceive('getEmail')->andReturn($verified->email);
        $socialForVerified->shouldReceive('getName')->andReturn('Verified Owner');
        $socialForVerified->shouldReceive('getAvatar')->andReturn(null);
        $driver3 = Mockery::mock();
        $driver3->shouldReceive('redirectUrl')->andReturnSelf();
        $driver3->shouldReceive('user')->once()->andReturn($socialForVerified);

        Socialite::shouldReceive('driver')->with('google')->times(3)->andReturn($driver1, $driver2, $driver3);

        // 1. New Google user -> redirected to role selection page FIRST
        $this->get(route('auth.google.callback'))->assertRedirect(route('auth.google.role'));
        $this->assertGuest();

        $rolePage = $this->get(route('auth.google.role'));
        $rolePage->assertStatus(200)
            ->assertSee('Choose Your Account Role', false)
            ->assertSee('Customer / Student', false)
            ->assertSee('Supplier / Manufacturer', false)
            ->assertDontSee('value="super_admin"', false)
            ->assertSee('NUB — Northern University Bangladesh', false);

        // Selecting supplier creates verified null-password user + supplier profile
        $this->post(route('auth.google.role.store'), [
            'role' => 'supplier',
        ])->assertRedirect(route('dashboard'));
        $created = User::latest('id')->first();
        $this->assertNull($created->password);
        $this->assertNotNull($created->email_verified_at);
        $this->assertNotNull($created->google_id);
        $this->assertSame('supplier', $created->role);
        $this->assertNotNull($created->supplier);

        // 2. Unverified existing email -> password MUST be reset to null & verified
        Auth::logout();
        $this->get(route('auth.google.callback'))->assertRedirect(route('dashboard'));
        $unverified->refresh();
        $this->assertNull($unverified->password);
        $this->assertNotNull($unverified->email_verified_at);
        $this->assertNotNull($unverified->google_id);

        // 3. Verified existing email -> links google_id WITHOUT resetting password
        Auth::logout();
        $this->get(route('auth.google.callback'))->assertRedirect(route('dashboard'));
        $verified->refresh();
        $this->assertEquals($origHash, $verified->password);
        $this->assertNotNull($verified->google_id);
    }

    public function test_suspended_and_inactive_users_cannot_login_or_stay_logged_in_and_admin_can_toggle(): void
    {
        $suspended = User::factory()->create([
            'email' => 'suspended-' . uniqid() . '@example.com',
            'password' => Hash::make('ValidPass123'),
            'role' => 'customer',
            'status' => 'suspended',
        ]);

        $inactive = User::factory()->create([
            'email' => 'inactive-' . uniqid() . '@example.com',
            'password' => Hash::make('ValidPass123'),
            'role' => 'customer',
            'status' => 'inactive',
        ]);

        // 1. Suspended user blocked from email/password login
        $this->seedCaptcha('AA11B');
        $this->post(route('login.post'), [
            'email' => $suspended->email,
            'password' => 'ValidPass123',
            'captcha' => 'aa11b',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // 2. Inactive user blocked from email/password login
        $this->seedCaptcha('CC22D');
        $this->post(route('login.post'), [
            'email' => $inactive->email,
            'password' => 'ValidPass123',
            'captcha' => 'cc22d',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // 3. Suspended user blocked from Google OAuth
        $socialSusp = Mockery::mock(SocialiteUser::class);
        $socialSusp->shouldReceive('getId')->andReturn('gid-susp-' . uniqid());
        $socialSusp->shouldReceive('getEmail')->andReturn($suspended->email);
        $socialSusp->shouldReceive('getName')->andReturn('Susp User');
        $socialSusp->shouldReceive('getAvatar')->andReturn(null);
        $driverS = Mockery::mock();
        $driverS->shouldReceive('redirectUrl')->andReturnSelf();
        $driverS->shouldReceive('user')->once()->andReturn($socialSusp);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($driverS);
        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // 4. Already-logged-in user gets kicked out immediately when suspended
        $this->actingAs($suspended)
            ->get(route('customer.dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // 5. Admin quick-status endpoint toggles active -> inactive -> suspended
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $target = User::factory()->create(['role' => 'customer', 'status' => 'active']);

        $this->actingAs($admin)
            ->post(route('admin.users.status', $target->id), ['status' => 'inactive'])
            ->assertSessionHas('success');
        $this->assertEquals('inactive', $target->fresh()->status);

        $this->actingAs($admin)
            ->post(route('admin.users.status', $target->id), ['status' => 'suspended'])
            ->assertSessionHas('success');
        $this->assertEquals('suspended', $target->fresh()->status);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'admin.user_status_updated',
            'user_id' => $admin->id,
        ]);
    }

    public function test_google_login_and_signup_do_not_redirect_non_admin_to_stale_admin_url(): void
    {
        // 1. New Google user with stale admin url.intended -> goes to /dashboard (not /admin-panel/users)
        $this->withSession([
            'url.intended' => url('/admin-panel/users'),
            'google_pending_user' => [
                'google_id' => 'gid-new-' . uniqid(),
                'email' => 'freshgoogle-' . uniqid() . '@example.com',
                'name' => 'Fresh Google Student',
                'avatar' => null,
            ],
        ])->post(route('auth.google.role.store'), [
            'role' => 'customer',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $this->assertEquals('customer', auth()->user()->role);
        $this->post(route('logout'));

        // 2. Existing supplier logging in via Google callback with stale admin url.intended -> goes to /dashboard
        $supplier = User::factory()->create([
            'email' => 'supgoogle-' . uniqid() . '@example.com',
            'google_id' => 'gid-sup-' . uniqid(),
            'role' => 'supplier',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        $socialSup = Mockery::mock(SocialiteUser::class);
        $socialSup->shouldReceive('getId')->andReturn($supplier->google_id);
        $socialSup->shouldReceive('getEmail')->andReturn($supplier->email);
        $socialSup->shouldReceive('getName')->andReturn($supplier->name);
        $socialSup->shouldReceive('getAvatar')->andReturn(null);
        $driver = Mockery::mock();
        $driver->shouldReceive('redirectUrl')->andReturnSelf();
        $driver->shouldReceive('user')->once()->andReturn($socialSup);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($driver);

        $this->withSession(['url.intended' => url('/admin-panel/users')])
            ->get(route('auth.google.callback'))
            ->assertRedirect(route('dashboard'));
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
