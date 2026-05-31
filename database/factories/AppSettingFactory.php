<?php

namespace Database\Factories;

use App\Models\AppSetting;
use App\Models\StudioApp;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AppSetting>
 */
class AppSettingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'studio_app_id' => StudioApp::factory(),
            'key' => fake()->unique()->slug(2),
            'label' => fake()->optional()->words(3, true),
            'description' => fake()->optional()->sentence(),
            'value' => fake()->word(),
            'type' => 'string',
            'group' => fake()->optional()->word(),
            'is_public' => false,
            'is_encrypted' => false,
            'sort_order' => 0,
        ];
    }

    public function public(): static
    {
        return $this->state(['is_public' => true]);
    }

    public function private(): static
    {
        return $this->state(['is_public' => false]);
    }

    public function encrypted(): static
    {
        return $this->state(['is_encrypted' => true]);
    }
}
