<?php

use App\Enums\Audience;
use App\Enums\School;
use App\Models\Link;

it('shows the four pages on the home page', function () {
    $this->get('/')
        ->assertOk()
        ->assertSeeInOrder(['Prep Pupils', 'Prep Staff', 'Senior Pupils', 'Senior Staff'])
        ->assertSee(route('audience', ['school' => 'senior', 'group' => 'staff']));
});

it('serves each page at its WordPress URL', function (string $path, Audience $audience) {
    $this->get($path)->assertOk()->assertSee($audience->label().' | Cranleigh Intranet', false);
})->with([
    ['/senior/staff', Audience::SeniorStaff],
    ['/senior/pupils', Audience::SeniorPupils],
    ['/prep/staff', Audience::PrepStaff],
    ['/prep/pupils', Audience::PrepPupils],
]);

it('404s for unknown pages', function () {
    $this->get('/senior/parents')->assertNotFound();
    $this->get('/juniors/staff')->assertNotFound();
});

it('shows only active links tagged for the page, in that page\'s order', function () {
    $mail = Link::factory()->on(Audience::SeniorStaff, Audience::PrepPupils)->create(['title' => 'Google Mail']);
    $isams = Link::factory()->on(Audience::SeniorStaff)->create(['title' => 'iSAMS']);
    Link::factory()->on(Audience::SeniorStaff)->inactive()->create(['title' => 'Hidden thing']);
    Link::factory()->on(Audience::PrepStaff)->create(['title' => 'Prep only']);

    // Put iSAMS first on Senior Staff only.
    $isams->placements()->update(['position' => 0]);

    $this->get('/senior/staff')
        ->assertSeeInOrder(['iSAMS', 'Google Mail'])
        ->assertDontSee('Hidden thing')
        ->assertDontSee('Prep only')
        ->assertSee($mail->url, false);

    $this->get('/prep/pupils')->assertSee('Google Mail')->assertDontSee('iSAMS');
});

it('renders the tile background colour and click-tracking hooks', function () {
    $link = Link::factory()->on(Audience::SeniorPupils)->create(['background_colour' => '#7F9C90']);

    $this->get('/senior/pupils')
        ->assertSee('--tile-bg: #7F9C90', false)
        ->assertSee('data-click-url="'.route('links.click', $link).'"', false)
        ->assertSee('data-audience="senior-pupils"', false);
});

it('does not show the admin link to guests or staff', function () {
    $this->get('/')->assertDontSee(route('admin.dashboard'));
    $this->actingAs(staff())->get('/')->assertDontSee(route('admin.dashboard'));
    $this->actingAs(schoolAdmin(School::Prep))->get('/')->assertSee(route('admin.dashboard'));
});
