<?php

use App\Enums\Audience;
use App\Enums\School;
use App\Models\Link;

it('lets admins into the admin area only with a school scope', function () {
    $this->get('/admin')->assertRedirect('/login');
    $this->actingAs(staff())->get('/admin')->assertForbidden();
    $this->actingAs(schoolAdmin())->get('/admin')->assertForbidden(); // admin role but no school
    $this->actingAs(schoolAdmin(School::Prep))->get('/admin')->assertOk();
    $this->actingAs(superAdmin())->get('/admin')->assertOk();
});

it('scopes link editing to the admin\'s schools', function () {
    $prepAdmin = schoolAdmin(School::Prep);
    $seniorOnly = Link::factory()->on(Audience::SeniorStaff)->create()->load('placements');
    $shared = Link::factory()->on(Audience::SeniorStaff, Audience::PrepStaff)->create()->load('placements');
    $prepOnly = Link::factory()->on(Audience::PrepPupils)->create()->load('placements');
    $untagged = Link::factory()->create()->load('placements');

    expect($prepAdmin->can('update', $seniorOnly))->toBeFalse()
        ->and($prepAdmin->can('update', $shared))->toBeTrue()
        ->and($prepAdmin->can('update', $prepOnly))->toBeTrue()
        ->and($prepAdmin->can('update', $untagged))->toBeTrue()
        ->and($prepAdmin->can('delete', $shared))->toBeFalse()
        ->and($prepAdmin->can('delete', $prepOnly))->toBeTrue();
});

it('lets an admin of both schools manage everything except users', function () {
    $both = schoolAdmin(School::Prep, School::Senior);
    $shared = Link::factory()->on(Audience::SeniorStaff, Audience::PrepStaff)->create()->load('placements');

    expect($both->can('delete', $shared))->toBeTrue()
        ->and($both->can('manage-users'))->toBeFalse()
        ->and($both->isSuperAdmin())->toBeFalse();

    $this->actingAs($both)->get('/admin/users')->assertForbidden();
    $this->actingAs(superAdmin())->get('/admin/users')->assertOk();
});

it('only lets admins reorder their own schools\' pages', function () {
    $this->actingAs(schoolAdmin(School::Senior))->get('/admin/pages/senior-staff')->assertOk();
    $this->actingAs(schoolAdmin(School::Senior))->get('/admin/pages/prep-staff')->assertForbidden();
});
