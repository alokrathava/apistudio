<?php

namespace App\Console\Commands;

use App\Enums\StudioAppStatus;
use App\Models\AppHealthAlert;
use App\Models\AppHealthAlertNotification;
use App\Models\StudioApp;
use App\Notifications\Health\AppHealthAlertDigestNotification;
use App\Services\Health\AppHealthNotificationSettings;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

#[Signature('api-health:send-digest
    {--app= : API namespace or ID of a specific app}
    {--frequency= : Override frequency (hourly or daily)}
    {--dry-run : Print what would be sent without sending}
    {--force : Skip duplicate-send check}')]
#[Description('Send health alert digest emails to configured recipients for each active app')]
class SendHealthAlertDigest extends Command
{
    public function handle(): int
    {
        $appFilter = $this->option('app');
        $frequencyOverride = $this->option('frequency');
        $dryRun = (bool) $this->option('dry-run');
        $force = (bool) $this->option('force');

        if ($dryRun) {
            $this->info('[dry-run] No digests will be sent.');
        }

        if ($frequencyOverride !== null && ! in_array($frequencyOverride, ['hourly', 'daily'], true)) {
            $this->error("Invalid --frequency value. Use 'hourly' or 'daily'.");

            return self::FAILURE;
        }

        $query = StudioApp::withoutTrashed()
            ->where('is_enabled', true)
            ->where('status', StudioAppStatus::Active);

        if ($appFilter !== null) {
            $query->where(function ($q) use ($appFilter) {
                $q->where('api_namespace', $appFilter)->orWhere('id', $appFilter);
            });
        }

        $apps = $query->with('appSettings')->get();

        if ($apps->isEmpty()) {
            $this->warn('No matching active apps found.');

            return self::SUCCESS;
        }

        $sent = 0;
        $skipped = 0;

        foreach ($apps as $app) {
            $settings = AppHealthNotificationSettings::for($app);

            if (! $settings->notificationsEnabled()) {
                $this->line("  <fg=gray>Skipped</> {$app->name} (notifications disabled)");
                $skipped++;

                continue;
            }

            if (! $settings->digestEnabled()) {
                $this->line("  <fg=gray>Skipped</> {$app->name} (digest disabled)");
                $skipped++;

                continue;
            }

            $frequency = $frequencyOverride ?? $settings->digestFrequency();
            $emails = $settings->notificationEmails();

            if (empty($emails)) {
                $this->line("  <fg=gray>Skipped</> {$app->name} (no recipients configured)");
                $skipped++;

                continue;
            }

            [$periodStart, $periodEnd] = $this->getPeriod($frequency);

            foreach ($emails as $email) {
                if (! $force && $this->alreadySentForPeriod($app->id, $email, $frequency, $periodStart)) {
                    $this->line("  <fg=gray>Skipped</> {$app->name} → {$email} (already sent for this {$frequency} period)");
                    $skipped++;

                    continue;
                }

                $alerts = AppHealthAlert::where('studio_app_id', $app->id)
                    ->where('triggered_at', '>=', $periodStart)
                    ->where('triggered_at', '<=', $periodEnd)
                    ->orderByDesc('triggered_at')
                    ->get();

                if ($dryRun) {
                    $this->line("  <fg=cyan>[dry-run]</> {$app->name} → {$email} | {$frequency} digest | {$alerts->count()} alert(s)");

                    continue;
                }

                $this->sendDigest($app, $email, $frequency, $periodStart, $periodEnd, $alerts);

                $this->line("  <fg=green>Sent</> {$app->name} → {$email} ({$frequency})");
                $sent++;
            }
        }

        if ($dryRun) {
            $this->info("[dry-run] Complete. {$skipped} app(s)/recipient(s) would be skipped.");
        } else {
            $this->info("{$sent} digest(s) sent. {$skipped} skipped.");
        }

        return self::SUCCESS;
    }

    /**
     * @return array{Carbon, Carbon}
     */
    private function getPeriod(string $frequency): array
    {
        $now = Carbon::now();

        $start = match ($frequency) {
            'hourly' => $now->copy()->subHour(),
            default => $now->copy()->subDay(),
        };

        return [$start, $now];
    }

    private function alreadySentForPeriod(int $appId, string $email, string $frequency, Carbon $periodStart): bool
    {
        return AppHealthAlertNotification::where('studio_app_id', $appId)
            ->where('channel', 'email')
            ->where('recipient', $email)
            ->where('status', 'sent')
            ->whereRaw("JSON_EXTRACT(payload, '$.notification_type') = ?", ['digest'])
            ->whereRaw("JSON_EXTRACT(payload, '$.frequency') = ?", [$frequency])
            ->where('sent_at', '>=', $periodStart)
            ->exists();
    }

    /**
     * @param  Collection<int, AppHealthAlert>  $alerts
     */
    private function sendDigest(
        StudioApp $app,
        string $email,
        string $frequency,
        Carbon $periodStart,
        Carbon $periodEnd,
        Collection $alerts,
    ): void {
        $notification = AppHealthAlertNotification::create([
            'app_health_alert_id' => null,
            'studio_app_id' => $app->id,
            'channel' => 'email',
            'recipient' => $email,
            'status' => 'pending',
            'subject' => (new AppHealthAlertDigestNotification($app, $frequency, $periodStart, $periodEnd, $alerts))->buildSubject(),
            'payload' => [
                'notification_type' => 'digest',
                'frequency' => $frequency,
                'period_start' => $periodStart->toIso8601String(),
                'period_end' => $periodEnd->toIso8601String(),
                'alert_count' => $alerts->count(),
            ],
        ]);

        try {
            Notification::route('mail', $email)
                ->notify(new AppHealthAlertDigestNotification($app, $frequency, $periodStart, $periodEnd, $alerts));

            $notification->markSent();
        } catch (\Throwable $e) {
            $notification->markFailed($e->getMessage());

            $this->warn("  Failed to send digest to {$email}: {$e->getMessage()}");
        }
    }
}
