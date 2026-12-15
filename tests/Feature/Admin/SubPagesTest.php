<?php

use App\Enums\Audience;
use App\Enums\School;
use App\Livewire\Admin\SubPages\Form;
use App\Livewire\Admin\SubPages\Index;
use App\Models\Link;
use App\Models\SubPage;
use Livewire\Livewire;

it('creates a sub-page with an address made from its title', function () {
    Livewire::actingAs(schoolAdmin(School::Senior))
        ->test(Form::class)
        ->set('title', 'Recruitment Hub')
        ->assertSet('slug', 'recruitment-hub')
        ->call('save')
        ->assertHasNoErrors();

    $subPage = SubPage::sole();

    expect($subPage->slug)->toBe('recruitment-hub')
        ->and($subPage->school)->toBe(School::Senior);
});

it('rejects addresses the intranet already uses', function (string $slug, string $error) {
    SubPage::factory()->create(['slug' => 'taken']);

    Livewire::actingAs(superAdmin())
        ->test(Form::class)
        ->set('title', 'Something')
        ->set('slug', $slug)
        ->call('save')
        ->assertHasErrors(['slug' => $error]);
})->with([
    ['admin', 'not_in'],
    ['taken', 'unique'],
]);

it('only lets an admin choose the schools they manage', function () {
    Livewire::actingAs(schoolAdmin(School::Prep))
        ->test(Form::class)
        ->assertSet('school', 'prep')
        ->set('title', 'Something')
        ->set('school', 'both')
        ->call('save')
        ->assertHasErrors(['school']);

    Livewire::actingAs(superAdmin())
        ->test(Form::class)
        ->set('title', 'Shared')
        ->set('school', 'both')
        ->call('save')
        ->assertHasNoErrors();

    expect(SubPage::sole()->school)->toBeNull();
});

it('lets admins of either school edit a shared sub-page, but not delete it', function () {
    $subPage = SubPage::factory()->forSchool(null)->create();
    $prepAdmin = schoolAdmin(School::Prep);

    expect($prepAdmin->can('update', $subPage))->toBeTrue()
        ->and($prepAdmin->can('delete', $subPage))->toBeFalse();

    $this->actingAs(schoolAdmin(School::Senior))
        ->get(route('admin.sub-pages.edit', SubPage::factory()->forSchool(School::Prep)->create()))
        ->assertForbidden();
});

it('will not delete a sub-page while a tile opens it', function () {
    $subPage = SubPage::factory()->create();
    $tile = Link::factory()->opening($subPage)->on(Audience::SeniorPupils)->create();

    Livewire::actingAs(superAdmin())->test(Index::class)->call('delete', $subPage->id);

    expect($subPage->fresh())->not->toBeNull();

    $tile->delete();
    Livewire::actingAs(superAdmin())->test(Index::class)->call('delete', $subPage->id);

    expect($subPage->fresh())->toBeNull();
});
