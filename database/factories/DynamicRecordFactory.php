<?php

namespace Database\Factories;

use App\Models\DynamicEntity;
use App\Models\DynamicRecord;
use App\Models\StudioApp;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DynamicRecord>
 */
class DynamicRecordFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $studioApp = StudioApp::factory();

        return [
            'studio_app_id' => $studioApp,
            'dynamic_entity_id' => DynamicEntity::factory(),
            'created_by_user_id' => null,
            'updated_by_user_id' => null,
            'data' => [],
            'status' => 'published',
            'published_at' => now(),
            'archived_at' => null,
            'metadata' => null,
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => 'draft', 'published_at' => null]);
    }

    public function archived(): static
    {
        return $this->state(['status' => 'archived', 'archived_at' => now()]);
    }

    public function published(): static
    {
        return $this->state(['status' => 'published', 'published_at' => now(), 'archived_at' => null]);
    }
}
