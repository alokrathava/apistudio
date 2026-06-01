<?php

namespace Database\Factories;

use App\Models\AppHealthAlert;
use App\Models\AppHealthAlertNotification;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AppHealthAlertNotification>
 */
class AppHealthAlertNotificationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $alert = AppHealthAlert::factory()->create();

        return [
            'app_health_alert_id' => $alert->id,
            'studio_app_id' => $alert->studio_app_id,
            'channel' => 'email',
            'recipient' => $this->faker->safeEmail(),
            'status' => 'pending',
            'subject' => '[API Studio] Alert notification',
            'payload' => null,
            'error_message' => null,
            'sent_at' => null,
            'failed_at' => null,
        ];
    }

    public function sent(): static
    {
        return $this->state([
            'status' => 'sent',
            'sent_at' => now(),
        ]);
    }

    public function failed(): static
    {
        return $this->state([
            'status' => 'failed',
            'failed_at' => now(),
            'error_message' => 'Connection refused',
        ]);
    }

    public function skipped(): static
    {
        return $this->state([
            'status' => 'skipped',
            'error_message' => 'Cooldown period active',
        ]);
    }

    public function forAlert(AppHealthAlert $alert): static
    {
        return $this->state([
            'app_health_alert_id' => $alert->id,
            'studio_app_id' => $alert->studio_app_id,
        ]);
    }

    public function webhook(): static
    {
        return $this->state([
            'channel' => 'webhook',
            'recipient' => 'example.com',
            'subject' => 'api_studio.health_alert.triggered',
            'payload' => ['notification_type' => 'alert', 'hmac_signed' => false],
        ]);
    }

    public function digest(): static
    {
        return $this->state([
            'app_health_alert_id' => null,
            'channel' => 'email',
            'subject' => '[API Studio] Daily Health Digest',
            'payload' => [
                'notification_type' => 'digest',
                'frequency' => 'daily',
                'period_start' => now()->subDay()->toIso8601String(),
                'period_end' => now()->toIso8601String(),
                'alert_count' => 0,
            ],
        ]);
    }
}
