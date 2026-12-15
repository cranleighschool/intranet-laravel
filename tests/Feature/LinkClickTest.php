<?php

use App\Enums\Audience;
use App\Models\Link;
use App\Models\LinkClick;
use App\Models\SubPage;

it('records a click from the page it was on', function () {
    $link = Link::factory()->on(Audience::PrepStaff)->create();

    $this->post(route('links.click', $link), ['page' => 'prep-staff'], ['Sec-Fetch-Site' => 'same-origin'])
        ->assertNoContent();

    expect(LinkClick::sole())
        ->link_id->toBe($link->id)
        ->audience->toBe(Audience::PrepStaff)
        ->user_id->toBeNull();
});

it('records a click on a sub-page', function () {
    $subPage = SubPage::factory()->create();
    $link = Link::factory()->on($subPage)->create();

    $this->post(route('links.click', $link), ['page' => $subPage->key()])->assertNoContent();

    expect(LinkClick::sole())
        ->sub_page_id->toBe($subPage->id)
        ->audience->toBeNull();
});

it('records who clicked when signed in', function () {
    $user = staff();
    $link = Link::factory()->create();

    $this->actingAs($user)->post(route('links.click', $link), ['page' => 'senior-staff'])->assertNoContent();

    expect(LinkClick::sole()->user_id)->toBe($user->id);
});

it('rejects clicks sent from other sites', function () {
    $link = Link::factory()->create();

    $this->post(route('links.click', $link), [], ['Sec-Fetch-Site' => 'cross-site'])->assertForbidden();

    expect(LinkClick::count())->toBe(0);
});

it('rejects an unknown page', function () {
    $link = Link::factory()->create();

    $this->postJson(route('links.click', $link), ['page' => 'parents'])->assertUnprocessable();
});

it('removes clicks when a link is deleted', function () {
    $link = Link::factory()->create();
    LinkClick::factory()->count(3)->for($link)->create();

    $link->delete();

    expect(LinkClick::count())->toBe(0);
});
