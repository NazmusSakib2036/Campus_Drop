<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class BangladeshPhone implements ValidationRule
{
    public const REGEX = '/^(?:01[3-9]\d{8}|\+8801[3-9]\d{8})$/';

    public static function normalize(?string $value): string
    {
        return preg_replace('/[\s\-]+/', '', trim((string) $value)) ?? '';
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $normalized = self::normalize((string) $value);

        if ($normalized === '') {
            $fail('Please enter a valid Bangladesh mobile number (11 digits starting with 01, or 14 characters starting with +8801).');
            return;
        }

        if (str_starts_with($normalized, '+8801')) {
            if (!preg_match('/^\+8801[3-9]\d{8}$/', $normalized)) {
                $fail('Numbers starting with +8801 must be exactly 14 characters (e.g. +8801712345678).');
            }
            return;
        }

        if (str_starts_with($normalized, '01')) {
            if (!preg_match('/^01[3-9]\d{8}$/', $normalized)) {
                $fail('Numbers starting with 01 must be exactly 11 digits (e.g. 01712345678).');
            }
            return;
        }

        $fail('Please enter a valid Bangladesh mobile number starting with 01 (11 digits) or +8801 (14 characters).');
    }
}
