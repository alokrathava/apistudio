<?php

namespace Database\Factories;

use App\Enums\ClientAccountStatus;
use App\Models\ClientAccount;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ClientAccount>
 */
class ClientAccountFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->company();
        $slug = Str::slug($name);

        return [
            'name' => $name,
            'slug' => $slug,
            'legal_name' => fake()->optional()->company(),
            'status' => ClientAccountStatus::Active,
            'contact_name' => fake()->optional()->name(),
            'contact_email' => fake()->optional()->safeEmail(),
            'contact_phone' => fake()->optional()->phoneNumber(),
            'website_url' => fake()->optional()->url(),
            'country' => fake()->optional()->countryCode(),
            'timezone' => fake()->optional()->timezone(),
            'billing_email' => fake()->optional()->safeEmail(),
            'support_email' => fake()->optional()->safeEmail(),
            'metadata' => null,
            'onboarded_at' => null,
            'suspended_at' => null,
            'archived_at' => null,
        ];
    }

    public function trial(): static
    {
        return $this->state(['status' => ClientAccountStatus::Trial]);
    }

    public function suspended(): static
    {
        return $this->state([
            'status' => ClientAccountStatus::Suspended,
            'suspended_at' => now(),
        ]);
    }

    public function archived(): static
    {
        return $this->state([
            'status' => ClientAccountStatus::Archived,
            'archived_at' => now(),
        ]);
    }
}
