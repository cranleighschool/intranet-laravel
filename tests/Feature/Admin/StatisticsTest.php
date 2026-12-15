<?php

use App\Enums\Audience;
use App\Livewire\Admin\Statistics;
use App\Models\Link;
use App\Models\LinkClick;
use App\Services\LinkStatistics;
use Livewire\Livewire;

it('ranks links by clicks within the period and page', function () {
    $mail = Link::factory()->create(['title' => 'Google Mail']);
    $isams = Link::factory()->create(['title' => 'iSAMS']);

    LinkClick::factory()->count(5)->for($mail)->create(['audience' => 'senior-staff', 'clicked_at' => now()->subDay()]);
    LinkClick::factory()->count(3)->for($isams)->create(['audience' => 'prep-staff', 'clicked_at' => now()->subDay()]);
    LinkClick::factory()->count(10)->for($isams)->create(['audience' => 'prep-staff', 'clicked_at' => now()->subDays(60)]);

    $stats = app(LinkStatistics::class);

    expect($stats->popularLinks(LinkStatistics::since(30))->pluck('title')->all())->toBe(['Google Mail', 'iSAMS'])
        ->and($stats->popularLinks()->pluck('title')->all())->toBe(['iSAMS', 'Google Mail'])
        ->and($stats->popularLinks(null, Audience::PrepStaff)->pluck('clicks_count')->all())->toBe([13])
        ->and($stats->totalClicks(LinkStatistics::since(7)))->toBe(8)
        ->and($stats->dailyClicks(LinkStatistics::since(7))->sum())->toBe(8);
});

it('renders the statistics page for each period', function (string $period) {
    LinkClick::factory()->count(4)->create();

    Livewire::actingAs(superAdmin())
        ->test(Statistics::class)
        ->set('period', $period)
        ->assertOk()
        ->assertSee('Links by popularity');
})->with(['7', '30', '90', '365', 'all']);
