<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\ResetPasswordWithOtpRequest;
use App\Http\Requests\Auth\SendPasswordResetOtpRequest;
use App\Http\Requests\Auth\VerifyPasswordResetOtpRequest;
use App\Models\User;
use App\Services\PasswordResetOtpService;
use Illuminate\Http\Request;

class PasswordResetOtpController extends Controller
{
    public function __construct(private PasswordResetOtpService $otpService)
    {
    }

    public function showForgotForm(Request $request)
    {
        $showCaptcha = $this->otpService->requiresCaptcha($request->ip(), old('email'));
        return view('auth.forgot-password', compact('showCaptcha'));
    }

    public function sendOtp(SendPasswordResetOtpRequest $request)
    {
        $email = strtolower(trim((string) $request->validated('email')));
        $result = $this->otpService->sendOtp($email, $request, enforceCooldown: false);

        if (!$result['ok']) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors([$result['error_field'] => $result['message']]);
        }

        $request->session()->put(PasswordResetOtpService::SESSION_PENDING_EMAIL, $email);
        $request->session()->forget(PasswordResetOtpService::SESSION_VERIFIED_KEY);

        return redirect()->route('password.otp.form')->with('status', $result['message']);
    }

    public function showOtpForm(Request $request)
    {
        $email = $request->session()->get(PasswordResetOtpService::SESSION_PENDING_EMAIL);
        if (!$email) {
            return redirect()->route('password.request')->withErrors(['email' => 'Please enter your email to request an OTP.']);
        }

        $cooldown = $this->otpService->getRemainingCooldownForEmail($email);
        $expiryMinutes = $this->otpService->expiryMinutes();
        $resendDelay = $this->otpService->resendDelaySeconds();

        return view('auth.forgot-password-otp', compact('email', 'cooldown', 'expiryMinutes', 'resendDelay'));
    }

    public function verifyOtp(VerifyPasswordResetOtpRequest $request)
    {
        $email = $request->session()->get(PasswordResetOtpService::SESSION_PENDING_EMAIL);
        if (!$email) {
            return redirect()->route('password.request')->withErrors(['email' => 'Your session expired. Please enter your email again.']);
        }

        $result = $this->otpService->verifyOtp($email, (string) $request->validated('otp'), $request);
        if (!$result['ok']) {
            return back()->withErrors(['otp' => $result['message']]);
        }

        return redirect()->route('password.reset.form')->with('status', $result['message']);
    }

    public function resendOtp(Request $request)
    {
        $email = $request->session()->get(PasswordResetOtpService::SESSION_PENDING_EMAIL);
        if (!$email) {
            return redirect()->route('password.request')->withErrors(['email' => 'Please enter your email to request an OTP.']);
        }

        $result = $this->otpService->sendOtp($email, $request, enforceCooldown: true);
        if (!$result['ok']) {
            return back()->withErrors(['otp' => $result['message']]);
        }

        return back()->with('status', $result['message']);
    }

    public function showResetForm(Request $request)
    {
        $verified = $this->otpService->getVerifiedSession($request);
        if (!$verified) {
            return redirect()->route('password.request')->withErrors(['email' => 'Please verify your OTP before resetting your password.']);
        }

        $email = $verified['email'];
        return view('auth.reset-password', compact('email'));
    }

    public function resetPassword(ResetPasswordWithOtpRequest $request)
    {
        $verified = $this->otpService->getVerifiedSession($request);
        if (!$verified) {
            return redirect()->route('password.request')->withErrors(['email' => 'Your reset session expired. Please verify a new OTP.']);
        }

        $user = User::find($verified['user_id']);
        if (!$user || strtolower($user->email) !== strtolower($verified['email'])) {
            $request->session()->forget([PasswordResetOtpService::SESSION_PENDING_EMAIL, PasswordResetOtpService::SESSION_VERIFIED_KEY]);
            return redirect()->route('password.request')->withErrors(['email' => 'Unable to locate account. Please try again.']);
        }

        $this->otpService->resetPassword($user, (string) $request->validated('password'), $request);

        return redirect()->route('login')->with('status', 'Your password has been reset successfully! You can now sign in with your new password.');
    }
}
