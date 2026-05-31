<?php

namespace Database\Factories;

use App\Models\DynamicEntity;
use App\Models\StudioApp;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<DynamicEntity>
 */
class DynamicEntityFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = $this->faker->words(2, true);
        $slug = Str::slug($name);

        return [
            'studio_app_id' => StudioApp::factory(),
            'name' => ucwords($name),
            'slug' => $slug,
            'description' => $this->faker->optional()->sentence(),
            'api_path' => $slug,
            'is_enabled' => true,
            'is_public' => false,
            'allow_create' => true,
            'allow_read' => true,
            'allow_update' => true,
            'allow_delete' => true,
            'metadata' => null,
        ];
    }

    public function disabled(): static
    {
        return $this->state(['is_enabled' => false]);
    }

    public function public(): static
    {
        return $this->state(['is_public' => true]);
    }

    public function readOnly(): static
    {
        return $this->state([
            'allow_create' => false,
            'allow_update' => false,
            'allow_delete' => false,
        ]);
    }
}
