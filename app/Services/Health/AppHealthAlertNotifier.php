<?php

namespace App\Services\Health;

use App\Models\AppHealthAlert;
use App\Models\AppHealthAlertNotification;
use App\Notifications\Health\AppHealthAlertTriggeredNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/**
 * Decides whether to send notifications for a health alert and records delivery history.
 * Respects per-app notification settings and cooldown to prevent duplicate spam.
 */
class AppHealthAlertNotifier
{
    public function __construct(
        private readonly AppHealthAlertNotification $notificationModel = new AppHealthAlertNotification,
    ) {}

    /**
     * Process notifications for a newly created health alert.
     * Catches all exceptions so evaluation is never broken by notification failures.
     */
    public function notify(AppHealthAlert $alert): void
    {
        try {
            $this->process($alert);
        } catch (\Throwable $e) {
            Log::warning('AppHealthAlertNotifier: unexpected error', [
                'alert_id' => $alert->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function process(AppHealthAlert $alert): void
    {
        $alert->loadMissing('studioApp.appSettings');
        $app = $alert->studioApp;

        if ($app === null) {
            return;
        }

        $settings = AppHealthNotificationSettings::for($app);

        if (! $settings->notificationsEnabled()) {
            return;
        }

        if ($alert->isWarning() && ! $settings->notifyWarning()) {
            return;
        }

        if ($alert->isCritical() && ! $settings->notifyCritical()) {
            return;
        }

        $emails = $settings->notificationEmails();
        $cooldown = $settings->cooldownMinutes();

        foreach ($emails as $email) {
            $this->sendEmailNotification($alert, $email, $cooldown);
        }

        if ($settings->webhookNotificationsEnabled()) {
            $this->sendWebhookNotification($alert, $settings, $cooldown);
        }
    }

    private function sendEmailNotification(AppHealthAlert $alert, string $email, int $cooldownMinutes): void
    {
        if ($this->isInCooldown($alert, 'email', $email, $cooldownMinutes)) {
            return;
        }

        $notification = AppHealthAlertNotification::create([
            'app_health_alert_id' => $alert->id,
            'studio_app_id' => $alert->studio_app_id,
            'channel' => 'email',
            'recipient' => $email,
            'status' => 'pending',
            'subject' => (new AppHealthAlertTriggeredNotification($alert))->buildSubject(),
            'payload' => [
                'notification_type' => 'alert',
                'alert_id' => $alert->id,
                'level' => $alert->level,
                'type' => $alert->type,
            ],
        ]);

        try {
            Notification::route('mail', $email)
                ->notify(new AppHealthAlertTriggeredNotification($alert));

            $notification->markSent();
        } catch (\Throwable $e) {
            $notification->markFailed($e->getMessage());

            Log::warning('AppHealthAlertNotifier: email delivery failed', [
                'alert_id' => $alert->id,
                'recipient' => $email,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function sendWebhookNotification(AppHealthAlert $alert, AppHealthNotificationSettings $settings, int $cooldownMinutes): void
    {
        $webhookRecipient = $settings->webhookUrl() ? parse_url($settings->webhookUrl(), PHP_URL_HOST) : 'webhook';

        if ($webhookRecipient !== null && $this->isInCooldown($alert, 'webhook', $webhookRecipient, $cooldownMinutes)) {
            return;
        }

        try {
            (new AppHealthWebhookDelivery($settings))->deliver($alert);
        } catch (\Throwable $e) {
            Log::warning('AppHealthAlertNotifier: webhook delivery error', [
                'alert_id' => $alert->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Returns true if a sent notification exists for the same app/type/level/channel/recipient
     * within the cooldown window.
     */
    private function isInCooldown(AppHealthAlert $alert, string $channel, string $recipient, int $cooldownMinutes): bool
    {
        if ($cooldownMinutes <= 0) {
            return false;
        }

        $since = Carbon::now()->subMinutes($cooldownMinutes);

        return AppHealthAlertNotification::where('studio_app_id', $alert->studio_app_id)
            ->where('channel', $channel)
            ->where('recipient', $recipient)
            ->where('status', 'sent')
            ->whereHas('appHealthAlert', function ($q) use ($alert) {
                $q->where('type', $alert->type)
                    ->where('level', $alert->level);
            })
            ->where('sent_at', '>=', $since)
            ->exists();
    }
}
