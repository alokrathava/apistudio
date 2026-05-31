<?php

namespace Database\Factories;

use App\Models\DynamicEntity;
use App\Models\DynamicField;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<DynamicField>
 */
class DynamicFieldFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $label = $this->faker->words(2, true);

        return [
            'dynamic_entity_id' => DynamicEntity::factory(),
            'key' => Str::snake($label),
            'label' => ucwords($label),
            'description' => $this->faker->optional()->sentence(),
            'type' => 'string',
            'is_required' => false,
            'is_unique' => false,
            'is_searchable' => false,
            'is_filterable' => false,
            'default_value' => null,
            'validation_rules' => null,
            'options' => null,
            'sort_order' => 0,
            'metadata' => null,
        ];
    }

    public function required(): static
    {
        return $this->state(['is_required' => true]);
    }

    public function unique(): static
    {
        return $this->state(['is_unique' => true]);
    }

    public function searchable(): static
    {
        return $this->state(['is_searchable' => true]);
    }

    public function ofType(string $type): static
    {
        return $this->state(['type' => $type]);
    }
}
