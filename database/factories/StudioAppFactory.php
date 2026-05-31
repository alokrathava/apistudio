<?php

namespace Database\Factories;

use App\Enums\StudioAppStatus;
use App\Models\StudioApp;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<StudioApp>
 */
class StudioAppFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);
        $slug = Str::slug($name);

        return [
            'name' => ucwords($name),
            'slug' => $slug,
            'description' => fake()->optional()->sentence(),
            'api_namespace' => $slug,
            'status' => StudioAppStatus::Active,
            'is_enabled' => true,
            'metadata' => null,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['status' => StudioAppStatus::Inactive]);
    }

    public function archived(): static
    {
        return $this->state(['status' => StudioAppStatus::Archived]);
    }

    public function disabled(): static
    {
        return $this->state(['is_enabled' => false]);
    }
}
