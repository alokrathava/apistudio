<?php

namespace Database\Factories;

use App\Models\Device;
use App\Models\DeviceCheckIn;
use App\Models\StudioApp;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeviceCheckIn>
 */
class DeviceCheckInFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'studio_app_id' => StudioApp::factory(),
            'device_id' => Device::factory(),
            'user_id' => null,
            'status' => 'ok',
            'battery_level' => $this->faker->optional()->numberBetween(0, 100),
            'charging_status' => $this->faker->optional()->randomElement(['charging', 'discharging', 'full']),
            'network_type' => $this->faker->optional()->randomElement(['wifi', 'cellular', 'ethernet']),
            'ip_address' => $this->faker->optional()->ipv4(),
            'app_version' => $this->faker->optional()->numerify('#.#.#'),
            'os_version' => $this->faker->optional()->numerify('##.#'),
            'health' => null,
            'telemetry' => null,
            'metadata' => null,
            'checked_in_at' => now(),
            'created_at' => now(),
        ];
    }
}
