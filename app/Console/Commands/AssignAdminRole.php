<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('admin:assign-role {email : The email address of the user} {role=super_admin : The admin role to assign (super_admin, admin, operator, viewer)}')]
#[Description('Assign an admin panel role to a user')]
class AssignAdminRole extends Command
{
    /** @var list<string> */
    private array $validRoles = ['super_admin', 'admin', 'operator', 'viewer'];

    public function handle(): int
    {
        $email = $this->argument('email');
        $role = $this->argument('role');

        if (! in_array($role, $this->validRoles, true)) {
            $this->error("Invalid role '{$role}'. Valid roles: ".implode(', ', $this->validRoles));

            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();

        if (! $user) {
            $this->error("No user found with email: {$email}");

            return self::FAILURE;
        }

        $user->assignRole($role);

        $this->info("Role '{$role}' assigned to {$user->name} ({$user->email}).");

        return self::SUCCESS;
    }
}
