<?php

use App\Enums\Audience;
use App\Enums\School;
use App\Models\Link;
use App\Models\SubPage;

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

it('shows the intranet\'s own not-found page, with links to the four pages', function () {
    $this->get('/no-such-page')
        ->assertNotFound()
        ->assertSee('Sorry, we can')
        ->assertSee(Audience::SeniorStaff->url());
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
        ->assertSee('data-page="senior-pupils"', false);
});

it('does not show the admin link to guests or staff', function () {
    $this->get('/')->assertDontSee(route('admin.dashboard'));
    $this->actingAs(staff())->get('/')->assertDontSee(route('admin.dashboard'));
    $this->actingAs(schoolAdmin(School::Prep))->get('/')->assertSee(route('admin.dashboard'));
});

it('shows a sub-page at its own address, with the tile that opens it', function () {
    $subPage = SubPage::factory()->create(['title' => 'e-safety resources', 'slug' => 'e-safety-resources']);
    Link::factory()->on($subPage)->create(['title' => 'ThinkUKnow']);
    Link::factory()->opening($subPage)->on(Audience::SeniorPupils)->create(['title' => 'e-safety']);

    $this->get('/senior/pupils')->assertSee('href="'.url('/e-safety-resources?from=senior-pupils').'"', false);

    $this->get('/e-safety-resources')
        ->assertOk()
        ->assertSee('e-safety resources | Cranleigh Intranet', false)
        ->assertSee('ThinkUKnow')
        ->assertSee('data-page="'.$subPage->key().'"', false);
});

it('hides a hidden sub-page and the tiles that open it', function () {
    $subPage = SubPage::factory()->hidden()->create(['slug' => 'recruitment']);
    Link::factory()->opening($subPage)->on(Audience::SeniorStaff)->create(['title' => 'Recruitment hub']);

    $this->get('/recruitment')->assertNotFound();
    $this->get('/senior/staff')->assertDontSee('Recruitment hub');
});

it('does not let a sub-page shadow the app\'s own addresses', function () {
    $this->get('/no-such-page')->assertNotFound();
    $this->get('/login')->assertOk();
});

it('shows breadcrumbs back to the page the sub-page was opened from', function () {
    $subPage = SubPage::factory()->forSchool(null)->create(['title' => 'Recruitment hub', 'slug' => 'recruitment']);
    Link::factory()->opening($subPage)->on(Audience::SeniorStaff, Audience::PrepStaff)->create();

    $crumb = fn (string $path, string $label) => '<li><a href="'.url($path).'" class="hover:underline">'.$label.'</a></li>';

    // From the Prep Staff tile, the trail leads back to Prep Staff.
    $this->get('/recruitment?from=prep-staff')
        ->assertSeeInOrder(['Breadcrumb', 'Home', 'Prep Staff', 'Recruitment hub'])
        ->assertSee($crumb('/prep/staff', 'Prep Staff'), false)
        ->assertDontSee($crumb('/senior/staff', 'Senior Staff'), false);

    $this->get('/recruitment?from=senior-staff')->assertSee($crumb('/senior/staff', 'Senior Staff'), false);

    // Without a (valid) source page, two pages could have opened it, so it doesn't guess.
    foreach (['/recruitment', '/recruitment?from=senior-pupils'] as $path) {
        $this->get($path)
            ->assertSeeInOrder(['Breadcrumb', 'Home', 'Recruitment hub'])
            ->assertDontSee($crumb('/prep/staff', 'Prep Staff'), false)
            ->assertDontSee($crumb('/senior/staff', 'Senior Staff'), false);
    }

    // When only one page has a tile opening it, that page is certain, even without a source page.
    $hub = SubPage::factory()->create(['title' => 'Staff hub', 'slug' => 'staff-hub']);
    Link::factory()->opening($hub)->on(Audience::SeniorStaff)->create();
    $this->get('/staff-hub')->assertSee($crumb('/senior/staff', 'Senior Staff'), false);

    // The main pages have no breadcrumbs, as on the old site.
    $this->get('/prep/staff')->assertDontSee('Breadcrumb');
});

it('builds the trail through nested sub-pages', function () {
    $hub = SubPage::factory()->create(['title' => 'Recruitment hub']);
    $vacancies = SubPage::factory()->create(['title' => 'Vacancies', 'slug' => 'vacancies']);
    Link::factory()->opening($hub)->on(Audience::SeniorStaff)->create();
    Link::factory()->opening($vacancies)->on($hub)->create();

    expect(array_map(fn ($page) => $page->label(), $vacancies->trail()))->toBe(['Senior Staff', 'Recruitment hub']);

    // Two sub-pages that open each other don't loop forever. The hub can now be opened from two pages,
    // so the trail stops at it rather than guess.
    Link::factory()->opening($hub)->on($vacancies)->create();

    expect(array_map(fn ($page) => $page->label(), $vacancies->trail()))->toBe(['Recruitment hub']);
});

it('redirects the old WordPress addresses of pages that became sub-pages', function (string $oldPath, string $newPath) {
    $this->get($oldPath)->assertMovedPermanently()->assertRedirect($newPath);
})->with([
    ['/senior/staff/staff-information-hub', '/staff-information-hub'],
    ['/safeguarding-video', '/safeguarding-videos'],
]);

it('adds Google Analytics to the public pages only when a measurement ID is set', function () {
    $this->get('/')->assertDontSee('googletagmanager.com', false);

    config(['services.google_analytics.measurement_id' => 'G-TEST123']);

    $this->get('/')->assertSee('googletagmanager.com/gtag/js?id=G-TEST123', false);
});

it('shows the live release on the intranet and in the admin, linked to it on GitHub, only when deployed from a release', function () {
    $admin = superAdmin();
    $this->get('/')->assertDontSee('/releases/tag/', false);
    $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertDontSee('/releases/tag/', false);

    config(['intranet.release' => 'v1.2.3']);
    $releaseUrl = 'https://github.com/cranleighschool/intranet-laravel/releases/tag/v1.2.3';

    $this->get('/')->assertSee($releaseUrl, false);
    $this->actingAs($admin)->get(route('admin.dashboard'))->assertSee($releaseUrl, false);
});
