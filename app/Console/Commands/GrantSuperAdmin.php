<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('intranet:grant-super-admin {email : Their Google Workspace email} {--name= : Name, if they have not signed in yet}')]
#[Description('Make someone a super admin (creates them if they have not signed in yet)')]
class GrantSuperAdmin extends Command
{
    public function handle(): int
    {
        $email = strtolower(trim($this->argument('email')));

        $user = User::query()->firstOrCreate(
            ['email' => $email],
            ['name' => $this->option('name') ?: $email],
        );

        if (! $user->hasAnyRole([Role::Staff->value, Role::Pupil->value])) {
            $user->assignRole(Role::Staff->value);
        }

        $user->assignRole(Role::SuperAdmin->value);

        $this->components->info("{$user->email} is now a super admin.");

        return self::SUCCESS;
    }
}
