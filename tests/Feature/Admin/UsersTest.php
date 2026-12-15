<?php

use App\Enums\School;
use App\Livewire\Admin\Users;
use App\Models\User;
use Livewire\Livewire;

it('makes someone an admin of both schools without making them super admin', function () {
    $user = staff();

    Livewire::actingAs(superAdmin())
        ->test(Users::class)
        ->call('edit', $user->id)
        ->set('access', 'admin')
        ->set('schools', ['senior', 'prep'])
        ->call('save')
        ->assertHasNoErrors();

    $user->refresh();

    expect($user->managedSchools()->all())->toBe([School::Senior, School::Prep])
        ->and($user->isSuperAdmin())->toBeFalse()
        ->and($user->hasRole('staff'))->toBeTrue();
});

it('requires a school for a scoped admin', function () {
    $user = staff();

    Livewire::actingAs(superAdmin())
        ->test(Users::class)
        ->call('edit', $user->id)
        ->set('access', 'admin')
        ->set('schools', [])
        ->call('save')
        ->assertHasErrors('schools');
});

it('removes admin scopes when access is taken away', function () {
    $user = schoolAdmin(School::Prep);

    Livewire::actingAs(superAdmin())
        ->test(Users::class)
        ->call('edit', $user->id)
        ->set('access', '')
        ->call('save');

    $user->refresh();

    expect($user->canAccessAdmin())->toBeFalse()
        ->and($user->getPermissionNames())->toBeEmpty();
});

it('stops a super admin demoting themselves', function () {
    $me = superAdmin();

    Livewire::actingAs($me)
        ->test(Users::class)
        ->call('edit', $me->id)
        ->set('access', 'admin')
        ->set('schools', ['prep'])
        ->call('save')
        ->assertHasErrors('access');

    expect($me->fresh()->isSuperAdmin())->toBeTrue();
});

it('adds a person by Cranleigh email before they sign in', function () {
    Livewire::actingAs(superAdmin())
        ->test(Users::class)
        ->set('newName', 'Pat Example')
        ->set('newEmail', 'PEX@cranleigh.org')
        ->call('addUser')
        ->assertHasNoErrors();

    expect(User::where('email', 'pex@cranleigh.org')->first()->hasRole('staff'))->toBeTrue();

    Livewire::actingAs(superAdmin())
        ->test(Users::class)
        ->set('newName', 'Outsider')
        ->set('newEmail', 'someone@gmail.com')
        ->call('addUser')
        ->assertHasErrors('newEmail');
});

it('is not available to scoped admins', function () {
    Livewire::actingAs(schoolAdmin(School::Prep, School::Senior))
        ->test(Users::class)
        ->assertForbidden();
});
