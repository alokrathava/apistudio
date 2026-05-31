<?php

namespace Database\Factories;

use App\Models\AppHealthAlert;
use App\Models\StudioApp;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AppHealthAlert>
 */
class AppHealthAlertFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $level = $this->faker->randomElement(['warning', 'critical']);
        $type = $this->faker->randomElement(['high_error_rate', 'high_5xx_rate', 'slow_response_time', 'critical_error_detected']);

        return [
            'studio_app_id' => StudioApp::factory(),
            'level' => $level,
            'status' => 'open',
            'type' => $type,
            'title' => ucfirst(str_replace('_', ' ', $type)).' detected',
            'message' => $this->faker->sentence(),
            'metrics' => [
                'total_requests' => $this->faker->numberBetween(10, 1000),
                'error_rate' => $this->faker->randomFloat(1, 0, 100),
            ],
            'triggered_at' => now(),
            'acknowledged_at' => null,
            'resolved_at' => null,
            'acknowledged_by_user_id' => null,
            'resolved_by_user_id' => null,
        ];
    }

    public function warning(): static
    {
        return $this->state(['level' => 'warning']);
    }

    public function critical(): static
    {
        return $this->state(['level' => 'critical']);
    }

    public function open(): static
    {
        return $this->state(['status' => 'open']);
    }

    public function acknowledged(): static
    {
        return $this->state([
            'status' => 'acknowledged',
            'acknowledged_at' => now(),
            'acknowledged_by_user_id' => User::factory(),
        ]);
    }

    public function resolved(): static
    {
        return $this->state([
            'status' => 'resolved',
            'resolved_at' => now(),
            'resolved_by_user_id' => User::factory(),
        ]);
    }
}
