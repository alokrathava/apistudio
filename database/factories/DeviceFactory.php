<?php

namespace Database\Factories;

use App\Models\Device;
use App\Models\StudioApp;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Device>
 */
class DeviceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'studio_app_id' => StudioApp::factory(),
            'device_type_id' => null,
            'registered_by_user_id' => null,
            'external_id' => null,
            'name' => $this->faker->optional()->words(2, true),
            'platform' => $this->faker->optional()->randomElement(['ios', 'android', 'linux', 'windows']),
            'os_version' => $this->faker->optional()->numerify('##.#'),
            'app_version' => $this->faker->optional()->numerify('#.#.#'),
            'model' => $this->faker->optional()->word(),
            'manufacturer' => $this->faker->optional()->company(),
            'status' => 'active',
            'trust_level' => 'unknown',
            'last_seen_at' => null,
            'last_ip_address' => null,
            'metadata' => null,
            'capabilities' => null,
            'registered_at' => now(),
            'revoked_at' => null,
        ];
    }

    public function pending(): static
    {
        return $this->state(['status' => 'pending']);
    }

    public function suspended(): static
    {
        return $this->state(['status' => 'suspended']);
    }

    public function revoked(): static
    {
        return $this->state(['status' => 'revoked', 'revoked_at' => now()]);
    }

    public function trusted(): static
    {
        return $this->state(['trust_level' => 'trusted']);
    }
}
