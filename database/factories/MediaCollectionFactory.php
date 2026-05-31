<?php

namespace Database\Factories;

use App\Enums\MediaVisibility;
use App\Models\MediaCollection;
use App\Models\StudioApp;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<MediaCollection>
 */
class MediaCollectionFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->words(2, true);

        return [
            'studio_app_id' => StudioApp::factory(),
            'name' => ucwords($name),
            'slug' => Str::slug($name),
            'description' => fake()->optional()->sentence(),
            'visibility' => MediaVisibility::Private,
            'metadata' => null,
            'is_enabled' => true,
        ];
    }

    public function public(): static
    {
        return $this->state(['visibility' => MediaVisibility::Public]);
    }

    public function private(): static
    {
        return $this->state(['visibility' => MediaVisibility::Private]);
    }

    public function internal(): static
    {
        return $this->state(['visibility' => MediaVisibility::Internal]);
    }

    public function disabled(): static
    {
        return $this->state(['is_enabled' => false]);
    }

    public function forApp(StudioApp $app): static
    {
        return $this->state(['studio_app_id' => $app->id]);
    }
}
