<?php

namespace App\Services\Health;

use App\Models\AppHealthAlert;
use App\Models\AppHealthAlertNotification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Delivers health alert events to a configured webhook URL with optional HMAC signing.
 * Never exposes the webhook secret in logs or history payloads.
 */
class AppHealthWebhookDelivery
{
    public function __construct(
        private readonly AppHealthNotificationSettings $settings,
    ) {}

    /**
     * Send a webhook notification for a health alert.
     * Returns the AppHealthAlertNotification record (sent or failed).
     */
    public function deliver(AppHealthAlert $alert): AppHealthAlertNotification
    {
        $deliveryId = (string) Str::uuid();
        $url = $this->settings->webhookUrl();

        $notification = AppHealthAlertNotification::create([
            'app_health_alert_id' => $alert->id,
            'studio_app_id' => $alert->studio_app_id,
            'channel' => 'webhook',
            'recipient' => $url ? parse_url($url, PHP_URL_HOST) : 'unknown',
            'status' => 'pending',
            'subject' => 'api_studio.health_alert.triggered',
            'payload' => $this->buildSanitizedPayload($alert, $deliveryId),
        ]);

        if ($url === null) {
            $notification->markSkipped('Webhook URL not configured or invalid');

            return $notification;
        }

        try {
            $rawPayload = json_encode($this->buildPayload($alert, $deliveryId), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);

            $headers = [
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'User-Agent' => 'API-Studio-Webhook/1.0',
                'X-API-Studio-Event' => 'api_studio.health_alert.triggered',
                'X-API-Studio-Delivery' => $deliveryId,
            ];

            $secret = $this->settings->webhookSecret();
            if ($secret !== null) {
                $signature = hash_hmac('sha256', $rawPayload, $secret);
                $headers['X-API-Studio-Signature'] = 'sha256='.$signature;
            }

            $response = Http::withHeaders($headers)
                ->timeout(5)
                ->withoutRedirecting()
                ->send('POST', $url, ['body' => $rawPayload]);

            if ($response->successful()) {
                $notification->markSent();
            } else {
                $notification->markFailed("HTTP {$response->status()}: ".$response->body());

                Log::warning('AppHealthWebhookDelivery: non-2xx response', [
                    'alert_id' => $alert->id,
                    'url_host' => parse_url($url, PHP_URL_HOST),
                    'status' => $response->status(),
                    'delivery_id' => $deliveryId,
                ]);
            }
        } catch (\Throwable $e) {
            $notification->markFailed($e->getMessage());

            Log::warning('AppHealthWebhookDelivery: delivery failed', [
                'alert_id' => $alert->id,
                'error' => $e->getMessage(),
                'delivery_id' => $deliveryId,
            ]);
        }

        return $notification;
    }

    /**
     * Build the full webhook payload (used for delivery only — never stored in history).
     *
     * @return array<string, mixed>
     */
    private function buildPayload(AppHealthAlert $alert, string $deliveryId): array
    {
        $app = $alert->studioApp;
        $metrics = $alert->metrics ?? [];

        return [
            'event' => 'api_studio.health_alert.triggered',
            'delivery_id' => $deliveryId,
            'app' => [
                'id' => $app?->id,
                'name' => $app?->name,
                'api_namespace' => $app?->api_namespace,
            ],
            'alert' => [
                'id' => $alert->id,
                'level' => $alert->level,
                'status' => $alert->status,
                'type' => $alert->type,
                'title' => $alert->title,
                'message' => $alert->message,
                'triggered_at' => $alert->triggered_at?->toIso8601String(),
            ],
            'metrics' => [
                'total_requests' => $metrics['total'] ?? null,
                'error_rate' => $metrics['error_rate'] ?? null,
                'server_errors' => $metrics['server_errors'] ?? null,
                'avg_duration_ms' => $metrics['avg_duration_ms'] ?? null,
            ],
        ];
    }

    /**
     * Build a sanitized payload for storing in notification history (no secrets).
     *
     * @return array<string, mixed>
     */
    private function buildSanitizedPayload(AppHealthAlert $alert, string $deliveryId): array
    {
        return [
            'notification_type' => 'alert',
            'delivery_id' => $deliveryId,
            'alert_id' => $alert->id,
            'level' => $alert->level,
            'type' => $alert->type,
            'hmac_signed' => $this->settings->hasWebhookSecret(),
        ];
    }
}
