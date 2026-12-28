<?php

namespace App\Console\Commands;

use App\Models\EmailSetting;
use App\Models\UserLoginDevice;
use App\Services\Email\EmailNotificationService;
use Illuminate\Console\Command;

class SendDailyLoginSummaryCommand extends Command
{
    protected $signature = 'email:send-login-summary';
    protected $description = 'Send the scheduled daily login digest email to admins when login_alert_mode is daily_summary.';

    public function handle(EmailNotificationService $emailService): int
    {
        $settings = EmailSetting::current();
        if (!$settings->global_enabled || $settings->login_alert_mode !== 'daily_summary') {
            $this->info('Skipped: daily_summary mode is not active.');
            return self::SUCCESS;
        }

        $devices = UserLoginDevice::with('user')
            ->where('included_in_daily_summary', false)
            ->orderByDesc('last_seen_at')
            ->limit(200)
            ->get();

        if ($devices->isEmpty()) {
            $this->info('No new logins to summarize.');
            return self::SUCCESS;
        }

        $rows = $devices->map(function (UserLoginDevice $d) {
            $userLabel = $d->user ? "{$d->user->name} ({$d->user->email})" : "User #{$d->user_id}";
            $time = $d->last_seen_at?->format('H:i') ?? '--:--';
            return "- [{$time}] {$userLabel} | {$d->ip_address} | {$d->device_summary} | {$d->location}";
        })->implode("\n");

        $dateStr = now()->toDateString();
        $emailService->dispatchToAdmins(
            eventKey: 'admin.login_daily_summary',
            variables: [
                'summary_date' => $dateStr,
                'login_count' => (string) $devices->count(),
                'summary_rows' => $rows,
                'admin_url' => route('admin.logs'),
            ],
            actionUrl: route('admin.logs'),
            dedupePrefix: "admin.login_daily_summary:{$dateStr}"
        );

        UserLoginDevice::whereIn('id', $devices->pluck('id'))->update(['included_in_daily_summary' => true]);

        $this->info("Daily login summary queued for {$devices->count()} login(s).");
        return self::SUCCESS;
    }
}
