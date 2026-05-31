<?php

namespace Database\Factories;

use App\Models\DeviceType;
use App\Models\StudioApp;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeviceType>
 */
class DeviceTypeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'studio_app_id' => StudioApp::factory(),
            'key' => $this->faker->unique()->slug(2),
            'name' => $this->faker->words(2, true),
            'description' => $this->faker->optional()->sentence(),
            'category' => $this->faker->randomElement(['mobile', 'tablet', 'robot', 'kiosk', 'sensor', 'gateway', 'wearable', 'unknown']),
            'capabilities' => null,
            'metadata' => null,
            'is_enabled' => true,
        ];
    }

    public function disabled(): static
    {
        return $this->state(['is_enabled' => false]);
    }
}
