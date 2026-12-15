<?php

use App\Enums\Audience;
use App\Enums\School;
use App\Livewire\Admin\PageOrder;
use App\Models\Link;
use App\Models\LinkAudience;
use Livewire\Livewire;

it('reorders one page without touching the others', function () {
    [$a, $b, $c] = Link::factory()->count(3)->on(Audience::PrepStaff, Audience::SeniorStaff)->create()->all();

    $placementC = LinkAudience::where('link_id', $c->id)->where('audience', 'prep-staff')->value('id');

    Livewire::actingAs(schoolAdmin(School::Prep))
        ->test(PageOrder::class, ['audience' => Audience::PrepStaff])
        ->call('sort', $placementC, 0);

    expect(Link::query()->onPage(Audience::PrepStaff)->pluck('id')->all())->toBe([$c->id, $a->id, $b->id])
        ->and(Link::query()->onPage(Audience::SeniorStaff)->pluck('id')->all())->toBe([$a->id, $b->id, $c->id]);
});

it('removes a link from one page only', function () {
    $link = Link::factory()->on(Audience::PrepStaff, Audience::PrepPupils)->create();
    $placement = $link->placements()->where('audience', 'prep-staff')->value('id');

    Livewire::actingAs(schoolAdmin(School::Prep))
        ->test(PageOrder::class, ['audience' => Audience::PrepStaff])
        ->call('removeFromPage', $placement);

    expect($link->fresh()->load('placements')->audiences()->all())->toBe([Audience::PrepPupils]);
});
