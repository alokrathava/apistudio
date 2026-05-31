<?php

namespace Database\Factories;

use App\Enums\ClientSmtpStatus;
use App\Models\ClientAccount;
use App\Models\ClientSmtpConfig;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClientSmtpConfig>
 */
class ClientSmtpConfigFactory extends Factory
{
    public function definition(): array
    {
        return [
            'client_account_id' => ClientAccount::factory(),
            'name' => fake()->words(2, true),
            'host' => fake()->domainName(),
            'port' => 587,
            'encryption' => 'tls',
            'username' => fake()->optional()->safeEmail(),
            'from_name' => fake()->optional()->name(),
            'from_email' => fake()->optional()->safeEmail(),
            'reply_to_email' => null,
            'status' => ClientSmtpStatus::Inactive,
            'last_tested_at' => null,
            'metadata' => null,
        ];
    }

    public function active(): static
    {
        return $this->state(['status' => ClientSmtpStatus::Active]);
    }

    public function failed(): static
    {
        return $this->state(['status' => ClientSmtpStatus::Failed]);
    }
}
