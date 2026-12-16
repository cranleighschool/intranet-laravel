<?php

use App\Enums\School;
use App\Livewire\Admin\System;
use App\Models\Link;
use App\Models\LinkClick;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

it('is only for super admins', function () {
    $this->actingAs(schoolAdmin(School::Senior, School::Prep))->get(route('admin.system'))->assertForbidden();
    $this->actingAs(superAdmin())->get(route('admin.system'))->assertOk()->assertSee('Maintenance mode');
});

it('clears and rebuilds the caches', function () {
    Artisan::shouldReceive('call')->once()->with('optimize:clear')->ordered();
    Artisan::shouldReceive('call')->once()->with('optimize')->ordered();
    Artisan::shouldReceive('output')->andReturn('done');

    Livewire::actingAs(superAdmin())->test(System::class)->call('refreshCaches')->assertSet('output', 'donedone');
});

it('takes the intranet down with a message, and brings it back up', function () {
    Artisan::shouldReceive('call')->once()->with('down', ['--render' => 'errors.503', '--retry' => 60, '--refresh' => 60]);
    Artisan::shouldReceive('call')->once()->with('up');
    Artisan::shouldReceive('output')->andReturn('');

    $component = Livewire::actingAs(superAdmin())->test(System::class)
        ->set('message', 'Back after lunch.')
        ->call('takeDown')
        ->assertHasNoErrors();

    expect(config('intranet.maintenance_message'))->toBe('Back after lunch.')
        ->and(Cache::get(System::MESSAGE_CACHE_KEY))->toBe('Back after lunch.')
        ->and(Activity::query()->latest('id')->value('description'))->toBe('intranet taken down for maintenance');

    $component->call('bringUp');

    expect(Cache::has(System::MESSAGE_CACHE_KEY))->toBeFalse();
});

it('shows the message on the maintenance page', function () {
    config(['intranet.maintenance_message' => 'Back after <lunch>.']);

    expect(view('errors.503', ['retryAfter' => 60])->render())
        ->toContain('Back after &lt;lunch&gt;.')
        ->toContain('checks again every minute');
});

it('keeps the admin area working while the intranet is down', function () {
    config(['app.maintenance.driver' => 'cache', 'app.maintenance.store' => 'array']);
    app()->maintenanceMode()->activate([]);

    $this->get('/')->assertServiceUnavailable()->assertSee('be back soon');
    $this->actingAs(superAdmin())->get(route('admin.system'))->assertOk()->assertSee('Down for maintenance');
});

it('clears every click, keeps the links, and records who did it', function () {
    $link = Link::factory()->create();
    LinkClick::factory()->count(3)->for($link)->create();

    Livewire::actingAs(superAdmin())->test(System::class)
        ->assertSee('3 clicks recorded since')
        ->call('clearStatistics')
        ->assertDispatched('notify', message: 'Statistics cleared: 3 clicks deleted.')
        ->assertSee('No clicks recorded yet.');

    $activity = Activity::query()->latest('id')->first();

    expect(LinkClick::query()->count())->toBe(0)
        ->and($link->fresh())->not->toBeNull()
        ->and($activity?->description)->toBe('statistics cleared')
        ->and($activity?->properties['clicks'])->toBe(3);
});
