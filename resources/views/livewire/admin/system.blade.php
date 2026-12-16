<div class="space-y-6">
    <div>
        <h1 class="text-3xl text-cranleigh">System</h1>
        <p class="text-sm text-slate-500">Run server tasks without signing in to the server. Each one is recorded with your name.</p>
    </div>

    <section class="rounded-lg bg-white p-5 shadow-sm">
        <h2 class="text-xl text-cranleigh">Clear and rebuild caches</h2>
        <p class="mt-1 text-sm text-slate-500">
            Clears the cached settings, routes, views and events, then builds them again
            (<code class="text-xs">optimize:clear</code> then <code class="text-xs">optimize</code>).
            Do this after changing <code class="text-xs">.env</code>, or if a change doesn't show up after an update.
            @if (app()->isLocal())
                <span class="block mt-1 text-amber-700">On this local copy it only clears them, so <code class="text-xs">.env</code> changes keep working.</span>
            @endif
        </p>
        <button type="button" wire:click="refreshCaches" wire:loading.attr="disabled" wire:target="refreshCaches"
                class="mt-4 cursor-pointer rounded-md bg-cranleigh px-4 py-2 text-sm font-semibold text-white hover:bg-cranleigh/90 disabled:opacity-50">
            <span wire:loading.remove wire:target="refreshCaches">Clear and rebuild caches</span>
            <span wire:loading wire:target="refreshCaches">Working…</span>
        </button>
    </section>

    <section @class(['rounded-lg p-5 shadow-sm', 'bg-white' => ! $isDown, 'bg-amber-50 ring-1 ring-amber-300' => $isDown])>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xl text-cranleigh">Maintenance mode</h2>
            @if ($isDown)
                <span class="rounded-full bg-amber-200 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-amber-900">Down for maintenance</span>
            @else
                <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-emerald-800">Live</span>
            @endif
        </div>

        @if ($isDown)
            <p class="mt-2 text-sm text-slate-700">
                Everyone who opens the intranet sees the maintenance page, and open pages check again every minute.
                The admin area still works, so you can bring it back from here.
            </p>
            @if (filled($currentMessage))
                <p class="mt-3 text-sm"><span class="font-semibold">Message:</span> {{ $currentMessage }}</p>
            @endif
            <button type="button" wire:click="bringUp" wire:loading.attr="disabled" wire:target="bringUp"
                    class="mt-4 cursor-pointer rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800 disabled:opacity-50">
                Bring the intranet back up
            </button>
        @else
            <p class="mt-2 text-sm text-slate-500">
                Shows a maintenance page instead of the intranet, for everyone, until you bring it back up.
                Remember the intranet is everyone's Chrome homepage. The admin area keeps working.
            </p>
            <form wire:submit="takeDown" class="mt-4 space-y-3">
                <div>
                    <label for="message" class="block text-sm font-semibold text-slate-700">Message for visitors <span class="font-normal text-slate-500">(optional)</span></label>
                    <textarea id="message" wire:model="message" rows="2" maxlength="500"
                              placeholder="The intranet is being updated and will be back in a few minutes."
                              class="mt-1 w-full max-w-xl rounded-md border border-slate-300 px-3 py-2 text-sm"></textarea>
                    @error('message') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
                <button type="submit" wire:loading.attr="disabled" wire:target="takeDown"
                        wire:confirm="Take the intranet down for everyone?"
                        class="cursor-pointer rounded-md bg-red-700 px-4 py-2 text-sm font-semibold text-white hover:bg-red-800 disabled:opacity-50">
                    Take the intranet down
                </button>
            </form>
        @endif
    </section>

    <section class="rounded-lg bg-white p-5 shadow-sm">
        <h2 class="text-xl text-cranleigh">Clear all statistics</h2>
        <p class="mt-1 text-sm text-slate-500">
            Deletes every tile click, so <a href="{{ route('admin.statistics') }}" class="underline">Statistics</a> starts again from nothing,
            e.g. to remove test clicks before go-live. Links and pages aren't touched. This can't be undone.
        </p>
        <p class="mt-3 text-sm text-slate-700">
            @if ($clickCount > 0)
                {{ number_format($clickCount) }} {{ Str::plural('click', $clickCount) }} recorded since {{ Illuminate\Support\Carbon::parse($firstClickAt)->format('j F Y') }}.
            @else
                No clicks recorded yet.
            @endif
        </p>
        <button type="button" wire:click="clearStatistics" wire:loading.attr="disabled" wire:target="clearStatistics"
                wire:confirm="Delete all {{ number_format($clickCount) }} {{ Str::plural('click', $clickCount) }}? This can't be undone."
                @disabled($clickCount === 0)
                class="mt-4 cursor-pointer rounded-md bg-red-700 px-4 py-2 text-sm font-semibold text-white hover:bg-red-800 disabled:cursor-not-allowed disabled:opacity-50">
            Clear all statistics
        </button>
    </section>

    @if ($output !== '')
        <section>
            <h2 class="mb-2 text-sm font-semibold text-slate-700">Output</h2>
            <pre class="overflow-x-auto rounded-lg bg-slate-900 p-4 text-xs text-slate-100">{{ $output }}</pre>
        </section>
    @endif
</div>
