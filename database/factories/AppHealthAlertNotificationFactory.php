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
}
