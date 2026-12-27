<?php

namespace App\Http\Controllers;

use App\Models\AiCredit;
use App\Models\University;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\EmailVerificationService;
use App\Services\ImageCaptchaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class AuthController extends Controller
{
    private const LOGIN_MAX_ATTEMPTS = 5;
    private const LOGIN_DECAY_SECONDS = 60;

    public function __construct(
        private EmailVerificationService $verificationService,
        private ImageCaptchaService $captchaService
    ) {}

    public function showLogin()
    {
        if (Auth::check()) {
            return Auth::user()->hasVerifiedEmailCode()
                ? redirect()->route('dashboard')
                : redirect()->route('verification.code.notice');
        }
        return view('auth.login');
    }

    public function captchaImage()
    {
        return $this->captchaService->generateImageResponse();
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
            'captcha' => 'required|string|max:12',
        ]);

        $throttleKey = Str::transliterate(Str::lower((string) $request->input('email')) . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, self::LOGIN_MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            ActivityLogger::log('auth', 'auth.login_rate_limited', "Login rate limit hit for {$request->input('email')}.", 'warning', null, ['email' => $request->input('email'), 'retry_after' => $seconds]);
            return back()->withErrors([
                'email' => "Too many login attempts. Please try again in {$seconds} seconds.",
            ])->onlyInput('email');
        }

        // Single-use, case-insensitive CAPTCHA verification
        if (!$this->captchaService->validateAndConsume($request->input('captcha'))) {
            RateLimiter::hit($throttleKey, self::LOGIN_DECAY_SECONDS);
            ActivityLogger::log('auth', 'auth.captcha_failed', "Invalid CAPTCHA on login for {$request->input('email')}.", 'warning', null, ['email' => $request->input('email')]);
            return back()->withErrors([
                'captcha' => 'Invalid or expired security code. Please type the new characters shown.',
            ])->onlyInput('email');
        }

        $credentials = $request->only('email', 'password');
        $remember = $request->boolean('remember');

        // Reject null-password Google-only accounts cleanly
        $candidate = User::where('email', $credentials['email'])->first();
        if ($candidate && in_array($candidate->status, ['suspended', 'inactive'], true)) {
            RateLimiter::hit($throttleKey, self::LOGIN_DECAY_SECONDS);
            ActivityLogger::log('auth', 'auth.login_blocked', "Blocked login for {$candidate->status} account {$candidate->email}.", 'warning', $candidate->id, ['status' => $candidate->status]);
            $msg = $candidate->status === 'suspended'
                ? 'Your account has been suspended by an administrator. Please contact support.'
                : 'Your account is currently inactive. Please contact an administrator to reactivate it.';
            return back()->withErrors(['email' => $msg])->onlyInput('email');
        }
        if ($candidate && $candidate->password === null) {
            RateLimiter::hit($throttleKey, self::LOGIN_DECAY_SECONDS);
            return back()->withErrors([
                'email' => 'This account uses Google Sign-In. Please click "Continue with Google".',
            ])->onlyInput('email');
        }

        if (Auth::attempt($credentials, $remember)) {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();
            $user = Auth::user();

            // Unverified accounts must verify their email code before accessing protected pages
            if (!$user->hasVerifiedEmailCode()) {
                ActivityLogger::log('auth', 'auth.login_unverified', "Unverified user {$user->email} redirected to OTP verification.", 'warning', $user->id, ['email' => $user->email]);
                try {
                    if (!$user->emailVerificationCode || $user->emailVerificationCode->isExpired() || $user->emailVerificationCode->hasExhaustedAttempts()) {
                        $this->verificationService->sendCode($user, enforceCooldown: false);
                    }
                } catch (Throwable $e) {
                    Log::warning('Failed to send OTP on unverified login: ' . $e->getMessage());
                    ActivityLogger::log('otp', 'otp.send_failed', "Failed to send OTP on login for {$user->email}: {$e->getMessage()}", 'danger', $user->id);
                }

                return redirect()->route('verification.code.notice')
                    ->with('warning', 'Please verify your email address to access your account.');
            }

            ActivityLogger::log('auth', 'auth.login', "User {$user->email} logged in ({$user->role}).", 'success', $user->id, ['role' => $user->role]);

            return redirect()->intended(route('dashboard'))
                ->with('success', 'Welcome back, ' . $user->name . '!');
        }

        RateLimiter::hit($throttleKey, self::LOGIN_DECAY_SECONDS);
        ActivityLogger::log('auth', 'auth.login_failed', "Failed login attempt for {$credentials['email']}.", 'warning', $candidate?->id, ['email' => $credentials['email']]);

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    public function showRegister()
    {
        if (Auth::check()) {
            return Auth::user()->hasVerifiedEmailCode()
                ? redirect()->route('dashboard')
                : redirect()->route('verification.code.notice');
        }
        $universities = University::where('is_active', true)->get();
        return view('auth.register', compact('universities'));
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'role' => 'required|in:customer,club_rep,designer,supplier',
            'phone' => 'nullable|string|max:20',
            'university_id' => 'nullable|exists:universities,id',
            'student_id' => 'nullable|string|max:50',
            'captcha' => 'required|string|max:12',
        ]);

        if (!$this->captchaService->validateAndConsume($request->input('captcha'))) {
            return back()->withErrors([
                'captcha' => 'Invalid or expired security code. Please type the new characters shown.',
            ])->withInput($request->except(['password', 'password_confirmation', 'captcha']));
        }

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'email_verified_at' => null,
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'phone' => $validated['phone'] ?? null,
            'university_id' => $validated['university_id'] ?? null,
            'student_id' => $validated['student_id'] ?? null,
            'status' => 'active',
        ]);

        AiCredit::create([
            'user_id' => $user->id,
            'balance' => 25,
            'total_used' => 0,
            'tier' => $user->role === 'club_rep' ? 'club' : ($user->role === 'designer' ? 'pro' : 'standard'),
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        ActivityLogger::log('auth', 'auth.registered', "New user registered: {$user->email} ({$user->role}).", 'success', $user->id, ['role' => $user->role, 'email' => $user->email]);

        try {
            $result = $this->verificationService->sendCode($user, enforceCooldown: false);
            return redirect()->route('verification.code.notice')->with('success', $result['message']);
        } catch (Throwable $e) {
            Log::error('Failed to send registration OTP email: ' . $e->getMessage());
            ActivityLogger::log('otp', 'otp.send_failed', "Registration OTP email failed for {$user->email}: {$e->getMessage()}", 'danger', $user->id);
            return redirect()->route('verification.code.notice')
                ->with('warning', 'Account created! We could not send the email right now—please click Resend once SMTP is configured.');
        }
    }

    public function showVerifyEmail()
    {
        $user = Auth::user();
        if ($user->hasVerifiedEmailCode()) {
            return redirect()->route('dashboard');
        }

        $cooldownSeconds = $user->emailVerificationCode?->remainingCooldownSeconds() ?? 0;

        return view('auth.verify-email', compact('cooldownSeconds'));
    }

    public function verifyEmail(Request $request)
    {
        $user = Auth::user();
        if ($user->hasVerifiedEmailCode()) {
            return redirect()->route('dashboard');
        }

        $validated = $request->validate([
            'code' => 'required|digits:6',
        ]);

        $result = $this->verificationService->verifyCode($user, $validated['code']);

        if (!$result['ok']) {
            return back()->withErrors(['code' => $result['message']]);
        }

        return redirect()->route('dashboard')
            ->with('success', 'Email verified! 25 free AI generation credits are ready in your studio.');
    }

    public function resendVerificationCode()
    {
        $user = Auth::user();
        if ($user->hasVerifiedEmailCode()) {
            return redirect()->route('dashboard');
        }

        try {
            $result = $this->verificationService->sendCode($user, enforceCooldown: true);
            if (!$result['sent']) {
                return back()->withErrors(['code' => $result['message']]);
            }
            return back()->with('success', $result['message']);
        } catch (Throwable $e) {
            Log::error('Failed to resend OTP email: ' . $e->getMessage());
            return back()->withErrors(['code' => 'Could not send email right now. Please check SMTP configuration in .env.']);
        }
    }

    public function redirectToGoogle()
    {
        if (empty(config('services.google.client_id')) || empty(config('services.google.client_secret'))) {
            return redirect()->route('login')->withErrors([
                'email' => 'Google Sign-In is not configured yet. Please add GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET to your .env file.',
            ]);
        }

        $redirectUri = config('services.google.redirect') ?: route('auth.google.callback');

        return Socialite::driver('google')->redirectUrl($redirectUri)->redirect();
    }

    public function handleGoogleCallback(Request $request)
    {
        $redirectUri = config('services.google.redirect') ?: route('auth.google.callback');

        try {
            $googleUser = Socialite::driver('google')->redirectUrl($redirectUri)->user();
        } catch (Throwable $e) {
            Log::warning('Google OAuth callback failed: ' . $e->getMessage());
            return redirect()->route('login')->withErrors([
                'email' => 'Google sign-in was cancelled or could not be completed. Please try again.',
            ]);
        }

        $googleId = (string) $googleUser->getId();
        $email = Str::lower(trim((string) $googleUser->getEmail()));

        if ($googleId === '' || $email === '') {
            return redirect()->route('login')->withErrors([
                'email' => 'Google did not provide a valid email address for this account.',
            ]);
        }

        // 1. Existing user already linked with this google_id
        $user = User::where('google_id', $googleId)->first();
        $oauthEvent = 'auth.google_login';

        if (!$user) {
            // 2. Check existing user by email
            $user = User::where('email', $email)->first();

            if ($user) {
                $updates = [
                    'google_id' => $googleId,
                ];

                if (!$user->avatar && $googleUser->getAvatar()) {
                    $updates['avatar'] = $googleUser->getAvatar();
                }

                // If the pre-existing account was NEVER verified, reset its password before linking
                // so a third party who registered someone else's email cannot keep password access.
                if (!$user->hasVerifiedEmailCode()) {
                    $updates['password'] = null;
                    $updates['email_verified_at'] = now();
                    $user->emailVerificationCode?->delete();
                    $oauthEvent = 'auth.google_linked_reset';
                } else {
                    $oauthEvent = 'auth.google_linked';
                }

                $user->forceFill($updates)->save();
            } else {
                // 3. Brand-new Google user: verified immediately, password nullable
                $user = User::create([
                    'name' => $googleUser->getName() ?: ($googleUser->getNickname() ?: 'CampusDrop User'),
                    'email' => $email,
                    'google_id' => $googleId,
                    'email_verified_at' => now(),
                    'password' => null,
                    'avatar' => $googleUser->getAvatar() ?: null,
                    'role' => 'customer',
                    'status' => 'active',
                ]);

                AiCredit::create([
                    'user_id' => $user->id,
                    'balance' => 25,
                    'total_used' => 0,
                    'tier' => 'standard',
                ]);
                $oauthEvent = 'auth.google_registered';
            }
        }

        if (in_array($user->status, ['suspended', 'inactive'], true)) {
            ActivityLogger::log('auth', 'auth.login_blocked', "Blocked Google login for {$user->status} account {$user->email}.", 'warning', $user->id, ['status' => $user->status, 'provider' => 'google']);
            $msg = $user->status === 'suspended'
                ? 'Your account has been suspended by an administrator. Please contact support.'
                : 'Your account is currently inactive. Please contact an administrator to reactivate it.';
            return redirect()->route('login')->withErrors(['email' => $msg]);
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();
        ActivityLogger::log('auth', $oauthEvent, "Google OAuth sign-in ({$oauthEvent}) for {$user->email}.", 'success', $user->id, ['role' => $user->role]);

        return redirect()->intended(route('dashboard'))
            ->with('success', 'Signed in with Google as ' . $user->name . '!');
    }

    public function logout(Request $request)
    {
        if ($u = Auth::user()) {
            ActivityLogger::log('auth', 'auth.logout', "User {$u->email} signed out.", 'info', $u->id);
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('info', 'You have been logged out.');
    }
}
