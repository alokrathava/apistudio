<?php

namespace Database\Factories;

use App\Models\AppModule;
use App\Models\StudioApp;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AppModule>
 */
class AppModuleFactory extends Factory
{
    protected static array $moduleKeys = [
        'auth',
        'settings',
        'feature_flags',
        'media',
        'devices',
        'dynamic_api',
        'observability',
    ];

    public function definition(): array
    {
        $moduleKey = fake()->unique()->randomElement(self::$moduleKeys);

        return [
            'studio_app_id' => StudioApp::factory(),
            'module_key' => $moduleKey,
            'name' => ucwords(str_replace('_', ' ', $moduleKey)),
            'description' => fake()->optional()->sentence(),
            'is_enabled' => true,
            'settings' => null,
        ];
    }

    public function disabled(): static
    {
        return $this->state(['is_enabled' => false]);
    }

    public function forApp(StudioApp $app): static
    {
        return $this->state(['studio_app_id' => $app->id]);
    }

    public function withKey(string $key): static
    {
        return $this->state([
            'module_key' => $key,
            'name' => ucwords(str_replace('_', ' ', $key)),
        ]);
    }
}
