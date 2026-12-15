<?php

use App\Models\LinkClick;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;

it('removes the user from clicks over a year old and keeps the clicks', function () {
    $user = User::factory()->create();
    $old = LinkClick::factory()->create(['user_id' => $user->id, 'clicked_at' => now()->subYear()->subDay()]);
    $recent = LinkClick::factory()->create(['user_id' => $user->id, 'clicked_at' => now()->subYear()->addDay()]);

    $this->artisan('intranet:anonymise-clicks')->assertSuccessful();

    expect($old->fresh()->user_id)->toBeNull()
        ->and($recent->fresh()->user_id)->toBe($user->id)
        ->and(LinkClick::count())->toBe(2);
});

it('runs the clean-up every day', function () {
    $commands = collect(app(Schedule::class)->events())->map->command->implode("\n");

    expect($commands)->toContain('intranet:anonymise-clicks')->toContain('activitylog:clean');
});
