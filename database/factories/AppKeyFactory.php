<?php

namespace Database\Factories;

use App\Models\AppKey;
use App\Models\StudioApp;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<AppKey>
 */
class AppKeyFactory extends Factory
{
    public function definition(): array
    {
        $rawKey = 'ask_' . Str::random(40);

        return [
            'studio_app_id' => StudioApp::factory(),
            'name' => fake()->words(3, true),
            'key_prefix' => substr($rawKey, 0, 12),
            'key_hash' => hash('sha256', $rawKey),
            'abilities' => null,
            'last_used_at' => null,
            'expires_at' => null,
            'revoked_at' => null,
        ];
    }

    public function revoked(): static
    {
        return $this->state(['revoked_at' => now()]);
    }

    public function expired(): static
    {
        return $this->state(['expires_at' => now()->subDay()]);
    }

    public function expiresIn(int $days): static
    {
        return $this->state(['expires_at' => now()->addDays($days)]);
    }

    public function forApp(StudioApp $app): static
    {
        return $this->state(['studio_app_id' => $app->id]);
    }
}
