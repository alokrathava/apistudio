<?php

namespace App\Services\Health;

use App\Models\StudioApp;

/**
 * Reads per-app alert notification configuration from AppSettings.
 * Falls back to safe defaults. Never exposes secrets.
 */
class AppHealthNotificationSettings
{
    private const DEFAULTS = [
        'health_notifications_enabled' => false,
        'health_notify_warning' => false,
        'health_notify_critical' => true,
        'health_notification_emails' => [],
        'health_notification_cooldown_minutes' => 60,
        'health_notification_digest_enabled' => false,
        'health_notification_digest_frequency' => 'daily',
        'health_webhook_notifications_enabled' => false,
        'health_webhook_url' => null,
        'health_webhook_secret' => null,
    ];

    private StudioApp $app;

    /** @var array<string, mixed> */
    private array $settings;

    public function __construct(StudioApp $app)
    {
        $this->app = $app;
        $this->settings = $app->appSettings
            ->pluck('value', 'key')
            ->all();
    }

    public static function for(StudioApp $app): self
    {
        return new self($app);
    }

    public function notificationsEnabled(): bool
    {
        return $this->bool('health_notifications_enabled', self::DEFAULTS['health_notifications_enabled']);
    }

    public function notifyWarning(): bool
    {
        return $this->bool('health_notify_warning', self::DEFAULTS['health_notify_warning']);
    }

    public function notifyCritical(): bool
    {
        return $this->bool('health_notify_critical', self::DEFAULTS['health_notify_critical']);
    }

    /**
     * Returns validated email addresses from the health_notification_emails setting.
     *
     * @return list<string>
     */
    public function notificationEmails(): array
    {
        $raw = $this->settings['health_notification_emails'] ?? null;

        if ($raw === null || $raw === '') {
            return [];
        }

        if (is_array($raw)) {
            $emails = $raw;
        } else {
            // Support comma-separated string
            $emails = array_map('trim', explode(',', (string) $raw));
        }

        return array_values(array_filter($emails, fn (string $e) => filter_var($e, FILTER_VALIDATE_EMAIL) !== false));
    }

    public function cooldownMinutes(): int
    {
        return $this->int('health_notification_cooldown_minutes', self::DEFAULTS['health_notification_cooldown_minutes']);
    }

    public function digestEnabled(): bool
    {
        return $this->bool('health_notification_digest_enabled', self::DEFAULTS['health_notification_digest_enabled']);
    }

    public function digestFrequency(): string
    {
        $raw = $this->settings['health_notification_digest_frequency'] ?? null;

        return in_array($raw, ['daily', 'hourly'], true) ? (string) $raw : 'daily';
    }

    public function webhookNotificationsEnabled(): bool
    {
        return $this->bool('health_webhook_notifications_enabled', self::DEFAULTS['health_webhook_notifications_enabled']);
    }

    public function webhookUrl(): ?string
    {
        $raw = $this->settings['health_webhook_url'] ?? null;

        if ($raw === null || $raw === '') {
            return null;
        }

        $url = filter_var((string) $raw, FILTER_VALIDATE_URL);

        return $url !== false ? $url : null;
    }

    /**
     * Returns whether a webhook secret is configured (without exposing the value).
     */
    public function hasWebhookSecret(): bool
    {
        $raw = $this->settings['health_webhook_secret'] ?? null;

        return $raw !== null && $raw !== '';
    }

    /**
     * Returns the webhook secret for signing payloads. Never log or expose this.
     */
    public function webhookSecret(): ?string
    {
        $raw = $this->settings['health_webhook_secret'] ?? null;

        return ($raw !== null && $raw !== '') ? (string) $raw : null;
    }

    /**
     * Returns a safe summary for UI display (no secrets).
     *
     * @return array<string, mixed>
     */
    public function toSafeArray(): array
    {
        return [
            'notifications_enabled' => $this->notificationsEnabled(),
            'notify_warning' => $this->notifyWarning(),
            'notify_critical' => $this->notifyCritical(),
            'notification_emails' => $this->notificationEmails(),
            'cooldown_minutes' => $this->cooldownMinutes(),
            'digest_enabled' => $this->digestEnabled(),
            'digest_frequency' => $this->digestFrequency(),
            'webhook_notifications_enabled' => $this->webhookNotificationsEnabled(),
            'webhook_url' => $this->webhookUrl(),
            'has_webhook_secret' => $this->hasWebhookSecret(),
        ];
    }

    private function bool(string $key, bool $default): bool
    {
        $raw = $this->settings[$key] ?? null;

        if ($raw === null) {
            return $default;
        }

        if (is_bool($raw)) {
            return $raw;
        }

        return in_array(strtolower((string) $raw), ['true', '1', 'yes', 'on'], true);
    }

    private function int(string $key, int $default): int
    {
        $raw = $this->settings[$key] ?? null;

        if ($raw === null) {
            return $default;
        }

        $value = filter_var($raw, FILTER_VALIDATE_INT);

        return $value !== false && $value > 0 ? $value : $default;
    }
}
