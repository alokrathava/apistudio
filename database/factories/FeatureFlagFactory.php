<?php

namespace Database\Factories;

use App\Models\FeatureFlag;
use App\Models\StudioApp;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeatureFlag>
 */
class FeatureFlagFactory extends Factory
{
    public function definition(): array
    {
        return [
            'studio_app_id' => StudioApp::factory(),
            'key' => fake()->unique()->slug(2),
            'name' => fake()->words(3, true),
            'description' => fake()->optional()->sentence(),
            'is_enabled' => false,
            'is_public' => true,
            'conditions' => null,
            'rollout_percentage' => null,
            'starts_at' => null,
            'ends_at' => null,
        ];
    }

    public function enabled(): static
    {
        return $this->state(['is_enabled' => true]);
    }

    public function disabled(): static
    {
        return $this->state(['is_enabled' => false]);
    }

    public function public(): static
    {
        return $this->state(['is_public' => true]);
    }

    public function private(): static
    {
        return $this->state(['is_public' => false]);
    }

    public function scheduledFuture(): static
    {
        return $this->state([
            'is_enabled' => true,
            'starts_at' => now()->addDay(),
        ]);
    }

    public function expired(): static
    {
        return $this->state([
            'is_enabled' => true,
            'ends_at' => now()->subDay(),
        ]);
    }
}
