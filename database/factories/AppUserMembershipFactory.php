<?php

namespace Database\Factories;

use App\Enums\AppUserMembershipStatus;
use App\Enums\AppUserRole;
use App\Models\AppUserMembership;
use App\Models\StudioApp;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AppUserMembership>
 */
class AppUserMembershipFactory extends Factory
{
    public function definition(): array
    {
        return [
            'studio_app_id' => StudioApp::factory(),
            'user_id' => User::factory(),
            'role' => AppUserRole::Viewer,
            'status' => AppUserMembershipStatus::Active,
            'permissions' => null,
            'joined_at' => now(),
            'last_active_at' => null,
        ];
    }

    public function invited(): static
    {
        return $this->state(['status' => AppUserMembershipStatus::Invited]);
    }

    public function suspended(): static
    {
        return $this->state(['status' => AppUserMembershipStatus::Suspended]);
    }

    public function removed(): static
    {
        return $this->state(['status' => AppUserMembershipStatus::Removed]);
    }

    public function owner(): static
    {
        return $this->state(['role' => AppUserRole::Owner]);
    }
}
