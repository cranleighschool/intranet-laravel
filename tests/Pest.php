<?php

use App\Enums\Role;
use App\Enums\School;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(fn () => $this->seed(RolesAndPermissionsSeeder::class))
    ->in('Feature');

function superAdmin(): User
{
    return tap(User::factory()->create())->assignRole(Role::Staff->value, Role::SuperAdmin->value);
}

function schoolAdmin(School ...$schools): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::Staff->value, Role::Admin->value);
    $user->givePermissionTo(array_map(fn (School $school) => $school->permission(), $schools));

    return $user;
}

function staff(): User
{
    return tap(User::factory()->create())->assignRole(Role::Staff->value);
}
