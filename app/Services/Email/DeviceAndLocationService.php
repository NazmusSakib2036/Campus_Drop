<?php

namespace App\Services\Email;

use Illuminate\Support\Facades\Http;

class DeviceAndLocationService
{
    public function parseUserAgent(?string $userAgent): string
    {
        $ua = trim((string) $userAgent);
        if ($ua === '') {
            return 'Unknown Device / Browser';
        }

        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'OPR/') || str_contains($ua, 'Opera') => 'Opera',
            str_contains($ua, 'Chrome/') => 'Chrome',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Safari/') && !str_contains($ua, 'Chrome/') => 'Safari',
            default => 'Browser',
        };

        $os = match (true) {
            str_contains($ua, 'Windows NT') => 'Windows',
            str_contains($ua, 'Mac OS X') || str_contains($ua, 'Macintosh') => 'macOS',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Unknown OS',
        };

        $device = (str_contains($ua, 'Mobile') || str_contains($ua, 'Android') || str_contains($ua, 'iPhone'))
            ? 'Mobile'
            : (str_contains($ua, 'iPad') || str_contains($ua, 'Tablet') ? 'Tablet' : 'Desktop');

        return "{$browser} on {$os} ({$device})";
    }

    public function resolveLocation(?string $ip): string
    {
        $ip = trim((string) $ip);
        if ($ip === '' || in_array($ip, ['127.0.0.1', '::1', 'localhost'], true) || str_starts_with($ip, '192.168.') || str_starts_with($ip, '10.')) {
            return 'Local / Private Network';
        }

        try {
            $res = Http::timeout(2)->get("https://ipapi.co/{$ip}/json/");
            if ($res->ok()) {
                $data = $res->json();
                $parts = array_filter([
                    $data['city'] ?? null,
                    $data['region'] ?? null,
                    $data['country_name'] ?? null,
                ]);
                if (!empty($parts)) {
                    return implode(', ', $parts);
                }
            }
        } catch (\Throwable) {
            // Gracefully fall back without blocking auth flow
        }

        return 'Approximate location unavailable';
    }

    public function makeFingerprint(?string $ip, ?string $userAgent): string
    {
        return hash('sha256', trim((string) $ip) . '|' . trim((string) $userAgent));
    }
}
