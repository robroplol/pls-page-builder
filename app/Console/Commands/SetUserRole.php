<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;

/** Sets a user's role from the command line, e.g. to make the first admin. */
class SetUserRole extends Command
{
    protected $signature = 'user:role {email : The user\'s email address} {role : admin or editor}';

    protected $description = 'Set a user\'s role (admin or editor)';

    public function handle(): int
    {
        $role = Role::tryFrom(strtolower($this->argument('role')));
        if (! $role) {
            $this->error('Role must be one of: '.implode(', ', array_column(Role::cases(), 'value')));

            return self::FAILURE;
        }

        $user = User::where('email', $this->argument('email'))->first();
        if (! $user) {
            $this->error('No user with that email address.');

            return self::FAILURE;
        }

        if ($role !== Role::Admin && $user->isLastAdmin()) {
            $this->error("{$user->email} is the only admin. Make someone else an admin first.");

            return self::FAILURE;
        }

        $user->role = $role;
        $user->save();

        $this->info("{$user->email} is now {$role->label()}.");

        return self::SUCCESS;
    }
}
