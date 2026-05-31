<?php

namespace Database\Factories;

use App\Enums\ClientSubscriptionStatus;
use App\Models\ClientAccount;
use App\Models\ClientSubscription;
use App\Models\SubscriptionPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClientSubscription>
 */
class ClientSubscriptionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'client_account_id' => ClientAccount::factory(),
            'subscription_plan_id' => null,
            'status' => ClientSubscriptionStatus::Trialing,
            'starts_at' => now(),
            'trial_ends_at' => now()->addDays(14),
            'current_period_starts_at' => null,
            'current_period_ends_at' => null,
            'ends_at' => null,
            'cancelled_at' => null,
            'metadata' => null,
        ];
    }

    public function active(): static
    {
        return $this->state([
            'status' => ClientSubscriptionStatus::Active,
            'trial_ends_at' => null,
            'current_period_starts_at' => now(),
            'current_period_ends_at' => now()->addMonth(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state([
            'status' => ClientSubscriptionStatus::Cancelled,
            'cancelled_at' => now(),
        ]);
    }

    public function withPlan(): static
    {
        return $this->state([
            'subscription_plan_id' => SubscriptionPlan::factory(),
        ]);
    }
}
