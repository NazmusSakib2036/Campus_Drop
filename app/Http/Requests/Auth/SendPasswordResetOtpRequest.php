<?php

namespace App\Http\Requests\Auth;

use App\Services\ImageCaptchaService;
use App\Services\PasswordResetOtpService;
use Illuminate\Foundation\Http\FormRequest;

class SendPasswordResetOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'email' => ['required', 'string', 'email', 'max:190'],
        ];

        $otpService = app(PasswordResetOtpService::class);
        if ($otpService->requiresCaptcha($this->ip(), (string) $this->input('email', ''))) {
            $rules['captcha'] = [
                'required',
                'string',
                'max:12',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (!app(ImageCaptchaService::class)->validateAndConsume((string) $value)) {
                        $fail('Invalid or expired security code. Please type the new characters shown.');
                    }
                },
            ];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Please enter your email address.',
            'email.email' => 'Please enter a valid email address.',
            'captcha.required' => 'Please complete the security CAPTCHA check.',
        ];
    }
}
