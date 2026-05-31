<?php

namespace Database\Factories;

use App\Models\ApiRequestLog;
use App\Models\StudioApp;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApiRequestLog>
 */
class ApiRequestLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'studio_app_id' => StudioApp::factory(),
            'user_id' => User::factory(),
            'method' => fake()->randomElement(['GET', 'POST', 'PUT', 'PATCH', 'DELETE']),
            'path' => '/api/'.fake()->slug(2),
            'route_name' => 'api.app.'.fake()->word(),
            'status_code' => fake()->randomElement([200, 201, 400, 401, 403, 404, 422, 500]),
            'duration_ms' => fake()->numberBetween(5, 500),
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
            'request_payload' => null,
            'response_payload' => null,
            'error_message' => null,
            'created_at' => now(),
        ];
    }

    public function successful(): static
    {
        return $this->state(['status_code' => 200]);
    }

    public function failed(): static
    {
        return $this->state([
            'status_code' => 422,
            'error_message' => 'Validation failed.',
        ]);
    }

    public function unauthenticated(): static
    {
        return $this->state([
            'user_id' => null,
            'status_code' => 401,
            'error_message' => 'Unauthenticated.',
        ]);
    }
}
