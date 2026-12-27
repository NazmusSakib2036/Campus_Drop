<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

class ActivityLogger
{
    private const REDACTED_KEYS = ['password', 'password_confirmation', 'code', 'otp', 'token', 'secret', 'api_key', 'gemini_api_key', 'openai_api_key'];

    /**
     * Record a structured activity event in MySQL activity_logs.
     * Fail-safe so logging issues never interrupt user workflows.
     */
    public static function log(
        string $category,
        string $action,
        string $description,
        string $level = 'info',
        ?int $userId = null,
        array $meta = []
    ): void {
        try {
            $req = app()->bound('request') ? request() : null;

            $sanitizedMeta = self::sanitizeMeta($meta);

            ActivityLog::create([
                'user_id' => $userId ?? Auth::id(),
                'category' => substr(strtolower($category), 0, 32),
                'action' => substr(strtolower($action), 0, 100),
                'level' => in_array($level, ['info', 'success', 'warning', 'danger'], true) ? $level : 'info',
                'description' => substr($description, 0, 1000),
                'meta' => empty($sanitizedMeta) ? null : $sanitizedMeta,
                'ip_address' => $req?->ip(),
                'user_agent' => $req ? substr((string) $req->userAgent(), 0, 500) : null,
            ]);
        } catch (Throwable $e) {
            Log::warning('ActivityLogger failed: ' . $e->getMessage());
        }
    }

    private static function sanitizeMeta(array $meta): array
    {
        $clean = [];
        foreach ($meta as $k => $v) {
            $keyLower = strtolower((string) $k);
            $isSensitive = false;
            foreach (self::REDACTED_KEYS as $bad) {
                if (str_contains($keyLower, $bad)) {
                    $isSensitive = true;
                    break;
                }
            }
            if ($isSensitive) {
                $clean[$k] = '[REDACTED]';
            } elseif (is_array($v)) {
                $clean[$k] = self::sanitizeMeta($v);
            } else {
                $clean[$k] = is_scalar($v) || $v === null ? $v : (string) json_encode($v);
            }
        }
        return $clean;
    }
}
