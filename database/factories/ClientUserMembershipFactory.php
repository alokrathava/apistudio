<?php

namespace Database\Factories;

use App\Enums\ClientUserMembershipStatus;
use App\Enums\ClientUserRole;
use App\Models\ClientAccount;
use App\Models\ClientUserMembership;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClientUserMembership>
 */
class ClientUserMembershipFactory extends Factory
{
    public function definition(): array
    {
        return [
            'client_account_id' => ClientAccount::factory(),
            'user_id' => User::factory(),
            'role' => ClientUserRole::Developer,
            'status' => ClientUserMembershipStatus::Active,
            'permissions' => null,
            'joined_at' => now(),
            'last_active_at' => null,
        ];
    }

    public function owner(): static
    {
        return $this->state(['role' => ClientUserRole::Owner]);
    }

    public function invited(): static
    {
        return $this->state([
            'status' => ClientUserMembershipStatus::Invited,
            'joined_at' => null,
        ]);
    }

    public function suspended(): static
    {
        return $this->state(['status' => ClientUserMembershipStatus::Suspended]);
    }
}
