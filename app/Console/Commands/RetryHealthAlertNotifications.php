<?php

namespace App\Console\Commands;

use App\Models\AppHealthAlert;
use App\Models\AppHealthAlertNotification;
use App\Models\StudioApp;
use App\Notifications\Health\AppHealthAlertDigestNotification;
use App\Notifications\Health\AppHealthAlertTriggeredNotification;
use App\Services\Health\AppHealthNotificationSettings;
use App\Services\Health\AppHealthWebhookDelivery;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

#[Signature('api-health:retry-notifications
    {--app= : API namespace or ID of a specific app}
    {--channel= : Filter by channel (email or webhook)}
    {--all : Retry all statuses, not just failed}
    {--dry-run : Print what would be retried without sending}')]
#[Description('Retry failed health alert notification deliveries')]
class RetryHealthAlertNotifications extends Command
{
    public function handle(): int
    {
        $appFilter = $this->option('app');
        $channelFilter = $this->option('channel');
        $retryAll = (bool) $this->option('all');
        $dryRun = (bool) $this->option('dry-run');

        if ($dryRun) {
            $this->info('[dry-run] No notifications will be retried.');
        }

        if ($channelFilter !== null && ! in_array($channelFilter, ['email', 'webhook'], true)) {
            $this->error("Invalid --channel value. Use 'email' or 'webhook'.");

            return self::FAILURE;
        }

        $query = AppHealthAlertNotification::query()
            ->with(['appHealthAlert.studioApp', 'studioApp.appSettings']);

        if (! $retryAll) {
            $query->where('status', 'failed');
        } else {
            $query->whereIn('status', ['failed', 'pending']);
        }

        if ($channelFilter !== null) {
            $query->where('channel', $channelFilter);
        }

        if ($appFilter !== null) {
            $query->whereHas('studioApp', function ($q) use ($appFilter) {
                $q->where('api_namespace', $appFilter)->orWhere('id', $appFilter);
            });
        }

        /** @var Collection<int, AppHealthAlertNotification> $records */
        $records = $query->get();

        if ($records->isEmpty()) {
            $this->info('No notifications to retry.');

            return self::SUCCESS;
        }

        $retried = 0;
        $failed = 0;

        foreach ($records as $record) {
            $app = $record->studioApp;

            if ($app === null) {
                $this->line("  <fg=gray>Skipped</> notification #{$record->id} (app not found)");

                continue;
            }

            $label = "{$app->name} → {$record->recipient} [{$record->channel}]";

            if ($dryRun) {
                $this->line("  <fg=cyan>[dry-run]</> Would retry: {$label}");

                continue;
            }

            $success = $this->retryRecord($record, $app);

            if ($success) {
                $this->line("  <fg=green>Retried</> {$label}");
                $retried++;
            } else {
                $this->line("  <fg=red>Failed</> {$label}");
                $failed++;
            }
        }

        if ($dryRun) {
            $this->info("[dry-run] {$records->count()} notification(s) would be retried.");
        } else {
            $this->info("{$retried} notification(s) retried successfully. {$failed} failed.");
        }

        return self::SUCCESS;
    }

    private function retryRecord(AppHealthAlertNotification $record, StudioApp $app): bool
    {
        $settings = AppHealthNotificationSettings::for($app);
        $payload = $record->payload ?? [];
        $notificationType = $payload['notification_type'] ?? 'alert';

        try {
            if ($record->channel === 'webhook') {
                return $this->retryWebhook($record, $settings);
            }

            if ($record->channel === 'email') {
                if ($notificationType === 'digest') {
                    return $this->retryDigestEmail($record, $app);
                }

                return $this->retryAlertEmail($record);
            }

            return false;
        } catch (\Throwable $e) {
            $record->markFailed($e->getMessage());

            return false;
        }
    }

    private function retryAlertEmail(AppHealthAlertNotification $record): bool
    {
        $alert = $record->appHealthAlert;

        if ($alert === null) {
            $record->markSkipped('Original alert no longer exists');

            return false;
        }

        $record->update(['status' => 'pending', 'error_message' => null, 'failed_at' => null]);

        Notification::route('mail', $record->recipient)
            ->notify(new AppHealthAlertTriggeredNotification($alert));

        $record->markSent();

        return true;
    }

    private function retryWebhook(AppHealthAlertNotification $record, AppHealthNotificationSettings $settings): bool
    {
        $alert = $record->appHealthAlert;

        if ($alert === null) {
            $record->markSkipped('Original alert no longer exists');

            return false;
        }

        if (! $settings->webhookNotificationsEnabled() || $settings->webhookUrl() === null) {
            $record->markSkipped('Webhook not configured or disabled');

            return false;
        }

        $record->update(['status' => 'pending', 'error_message' => null, 'failed_at' => null]);

        $result = (new AppHealthWebhookDelivery($settings))->deliver($alert);

        return $result->isSent();
    }

    private function retryDigestEmail(AppHealthAlertNotification $record, StudioApp $app): bool
    {
        $payload = $record->payload ?? [];
        $frequency = $payload['frequency'] ?? 'daily';
        $periodStart = isset($payload['period_start']) ? Carbon::parse($payload['period_start']) : now()->subDay();
        $periodEnd = isset($payload['period_end']) ? Carbon::parse($payload['period_end']) : now();

        $alerts = AppHealthAlert::where('studio_app_id', $app->id)
            ->where('triggered_at', '>=', $periodStart)
            ->where('triggered_at', '<=', $periodEnd)
            ->orderByDesc('triggered_at')
            ->get();

        $record->update(['status' => 'pending', 'error_message' => null, 'failed_at' => null]);

        Notification::route('mail', $record->recipient)
            ->notify(new AppHealthAlertDigestNotification($app, $frequency, $periodStart, $periodEnd, $alerts));

        $record->markSent();

        return true;
    }
}
