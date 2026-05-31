<?php

namespace Database\Factories;

use App\Enums\SubscriptionPlanStatus;
use App\Models\SubscriptionPlan;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<SubscriptionPlan>
 */
class SubscriptionPlanFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'key' => Str::slug($name),
            'name' => ucwords($name),
            'description' => fake()->optional()->sentence(),
            'status' => SubscriptionPlanStatus::Active,
            'price_cents' => fake()->numberBetween(0, 10000),
            'currency' => 'CAD',
            'billing_interval' => fake()->randomElement(['monthly', 'yearly', null]),
            'limits' => null,
            'features' => null,
            'metadata' => null,
            'is_public' => false,
            'sort_order' => 0,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['status' => SubscriptionPlanStatus::Inactive]);
    }

    public function public(): static
    {
        return $this->state(['is_public' => true]);
    }

    public function free(): static
    {
        return $this->state(['price_cents' => 0]);
    }
}
