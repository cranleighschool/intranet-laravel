<?php

use App\Enums\Audience;
use App\Enums\School;
use App\Livewire\Admin\Links\Form;
use App\Livewire\Admin\Links\Index;
use App\Models\Link;
use App\Models\SubPage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

it('creates a link on several pages with an uploaded icon', function () {
    Storage::fake('public');

    Livewire::actingAs(superAdmin())
        ->test(Form::class)
        ->set('title', 'Room Booking')
        ->set('url', 'https://cranleigh.roombookingsystem.co.uk')
        ->set('background_colour', '#7f9c90')
        ->set('pages', ['senior-staff', 'prep-staff'])
        ->set('iconUpload', UploadedFile::fake()->image('booking.png', 64, 64))
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.links.index'));

    $link = Link::with('placements')->sole();

    expect($link->title)->toBe('Room Booking')
        ->and($link->background_colour)->toBe('#7F9C90')
        ->and($link->audiences()->all())->toBe([Audience::SeniorStaff, Audience::PrepStaff]);

    Storage::disk('public')->assertExists($link->icon);
});

it('validates the link', function () {
    Livewire::actingAs(superAdmin())
        ->test(Form::class)
        ->set('title', '')
        ->set('url', 'javascript:alert(1)')
        ->set('background_colour', 'red')
        ->set('iconUpload', UploadedFile::fake()->create('icon.svg', 10, 'image/svg+xml'))
        ->call('save')
        ->assertHasErrors(['title', 'url', 'background_colour', 'iconUpload']);

    expect(Link::count())->toBe(0);
});

it('appends a newly tagged link to the end of the page and keeps existing positions', function () {
    $first = Link::factory()->on(Audience::PrepStaff)->create();
    $link = Link::factory()->on(Audience::SeniorStaff)->create();

    $link->syncPages([Audience::SeniorStaff, Audience::PrepStaff]);

    expect($link->placements()->where('audience', 'prep-staff')->value('position'))
        ->toBeGreaterThan($first->placements()->value('position'));
});

it('stops a scoped admin changing another school\'s tags', function () {
    $prepAdmin = schoolAdmin(School::Prep);
    $link = Link::factory()->on(Audience::SeniorStaff, Audience::PrepStaff)->create();

    // Tries to drop Senior Staff and add Prep Pupils.
    Livewire::actingAs($prepAdmin)
        ->test(Form::class, ['link' => $link])
        ->set('pages', ['prep-staff', 'prep-pupils'])
        ->call('save')
        ->assertHasNoErrors();

    expect($link->fresh()->load('placements')->audiences()->all())
        ->toBe([Audience::SeniorStaff, Audience::PrepStaff, Audience::PrepPupils]);
});

it('forbids a scoped admin from opening another school\'s link', function () {
    $link = Link::factory()->on(Audience::SeniorPupils)->create();

    $this->actingAs(schoolAdmin(School::Prep))
        ->get(route('admin.links.edit', $link))
        ->assertForbidden();
});

it('lists only the admin\'s own links and hides others', function () {
    Link::factory()->on(Audience::SeniorPupils)->create(['title' => 'Senior thing']);
    Link::factory()->on(Audience::PrepPupils)->create(['title' => 'Prep thing']);

    Livewire::actingAs(schoolAdmin(School::Prep))
        ->test(Index::class)
        ->assertSee('Prep thing')
        ->assertDontSee('Senior thing');
});

it('toggles visibility and deletes from the list', function () {
    $link = Link::factory()->on(Audience::PrepPupils)->create();

    Livewire::actingAs(schoolAdmin(School::Prep))
        ->test(Index::class)
        ->call('toggleActive', $link->id)
        ->assertDispatched('notify');

    expect($link->fresh()->is_active)->toBeFalse();

    Livewire::actingAs(schoolAdmin(School::Prep))->test(Index::class)->call('delete', $link->id);

    expect(Link::count())->toBe(0);
});

it('will not let a prep admin delete a link shared with the senior school', function () {
    $link = Link::factory()->on(Audience::SeniorStaff, Audience::PrepStaff)->create();

    Livewire::actingAs(schoolAdmin(School::Prep))
        ->test(Index::class)
        ->call('delete', $link->id)
        ->assertForbidden();

    expect(Link::count())->toBe(1);
});

it('creates a tile that opens a sub-page, and puts links on a sub-page', function () {
    $subPage = SubPage::factory()->forSchool(School::Senior)->create();

    Livewire::actingAs(schoolAdmin(School::Senior))
        ->test(Form::class)
        ->set('title', 'Recruitment hub')
        ->set('opens', 'sub-page')
        ->set('opens_sub_page_id', $subPage->id)
        ->set('pages', ['senior-staff'])
        ->call('save')
        ->assertHasNoErrors();

    Livewire::actingAs(schoolAdmin(School::Senior))
        ->withQueryParams(['page' => $subPage->key()])
        ->test(Form::class)
        ->assertSet('pages', [$subPage->key()])
        ->set('title', 'Vacancies')
        ->set('url', 'https://www.cranleigh.org/vacancies')
        ->call('save')
        ->assertHasNoErrors();

    $tile = Link::where('title', 'Recruitment hub')->sole();

    expect($tile->url)->toBeNull()
        ->and($tile->opens_sub_page_id)->toBe($subPage->id)
        ->and(Link::query()->onPage($subPage)->pluck('title')->all())->toBe(['Vacancies']);
});

it('requires a sub-page when the tile opens one', function () {
    Livewire::actingAs(superAdmin())
        ->test(Form::class)
        ->set('title', 'Recruitment hub')
        ->set('opens', 'sub-page')
        ->call('save')
        ->assertHasErrors(['opens_sub_page_id'])
        ->assertHasNoErrors(['url']);
});

it('stops a scoped admin putting links on another school\'s sub-page', function () {
    $subPage = SubPage::factory()->forSchool(School::Senior)->create();

    Livewire::actingAs(schoolAdmin(School::Prep))
        ->test(Form::class)
        ->set('title', 'Sneaky')
        ->set('url', 'https://example.com')
        ->set('pages', [$subPage->key(), 'prep-staff'])
        ->call('save')
        ->assertHasNoErrors();

    expect(Link::where('title', 'Sneaky')->sole()->pages()->map->key()->all())->toBe(['prep-staff']);
});
