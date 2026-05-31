<?php

namespace Database\Factories;

use App\Enums\ClientDomainStatus;
use App\Models\ClientAccount;
use App\Models\ClientDomain;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ClientDomain>
 */
class ClientDomainFactory extends Factory
{
    public function definition(): array
    {
        return [
            'client_account_id' => ClientAccount::factory(),
            'domain' => fake()->unique()->domainName(),
            'status' => ClientDomainStatus::Pending,
            'verification_token' => Str::random(32),
            'verified_at' => null,
            'primary_at' => null,
            'metadata' => null,
        ];
    }

    public function verified(): static
    {
        return $this->state([
            'status' => ClientDomainStatus::Verified,
            'verified_at' => now(),
        ]);
    }

    public function primary(): static
    {
        return $this->verified()->state([
            'primary_at' => now(),
        ]);
    }
}
