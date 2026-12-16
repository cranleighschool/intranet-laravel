<?php

namespace App\Livewire\Admin;

use App\Models\LinkClick;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Super admins only: Artisan commands that are useful without a shell on the server.
 *
 * While the intranet is down for maintenance, the admin area, sign-in and Livewire stay reachable
 * (see bootstrap/app.php), so it can always be brought back up from here.
 */
#[Layout('layouts::admin')]
#[Title('System')]
class System extends Component
{
    /**
     * Where the current maintenance message is kept, to show it on this screen while the intranet is down.
     */
    public const string MESSAGE_CACHE_KEY = 'intranet.maintenance_message';

    public string $message = '';

    /** The output of the last command, shown under the buttons. */
    public string $output = '';

    public function mount(): void
    {
        $this->authorize('manage-system');
    }

    public function refreshCaches(): void
    {
        $this->authorize('manage-system');

        Artisan::call('optimize:clear');
        $output = Artisan::output();

        // Cached config stops .env changes being picked up while you develop, so only rebuild elsewhere.
        if (! app()->isLocal()) {
            Artisan::call('optimize');
            $output .= Artisan::output();
        }

        $this->output = trim($output);

        activity()->log('caches cleared and rebuilt');
        $this->dispatch('notify', message: 'Caches cleared and rebuilt.');
    }

    public function takeDown(): void
    {
        $this->authorize('manage-system');

        $this->validate(['message' => ['nullable', 'string', 'max:500']]);
        $message = trim($this->message);

        // The maintenance page is rendered once, now, so it can be shown without booting the app.
        config(['intranet.maintenance_message' => $message]);

        Artisan::call('down', [
            '--render' => 'errors.503',
            '--retry' => 60,
            '--refresh' => 60,
        ]);
        $this->output = trim(Artisan::output());

        Cache::forever(self::MESSAGE_CACHE_KEY, $message);

        activity()->withProperties(['message' => $message])->log('intranet taken down for maintenance');
        $this->dispatch('notify', message: 'The intranet is down for maintenance.');
    }

    public function bringUp(): void
    {
        $this->authorize('manage-system');

        Artisan::call('up');
        $this->output = trim(Artisan::output());

        Cache::forget(self::MESSAGE_CACHE_KEY);
        $this->message = '';

        activity()->log('intranet brought back up');
        $this->dispatch('notify', message: 'The intranet is back up.');
    }

    /**
     * Deletes every tile click, so the statistics start again from nothing. Links and pages are untouched.
     */
    public function clearStatistics(): void
    {
        $this->authorize('manage-system');

        $deleted = LinkClick::query()->delete();
        $this->output = '';

        activity()->withProperties(['clicks' => $deleted])->log('statistics cleared');
        $this->dispatch('notify', message: 'Statistics cleared: '.number_format($deleted).' '.Str::plural('click', $deleted).' deleted.');
    }

    public function render(): View
    {
        $isDown = app()->isDownForMaintenance();

        return view('livewire.admin.system', [
            'isDown' => $isDown,
            'currentMessage' => $isDown ? Cache::get(self::MESSAGE_CACHE_KEY) : null,
            'clickCount' => LinkClick::query()->count(),
            'firstClickAt' => LinkClick::query()->min('clicked_at'),
        ]);
    }
}
