<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl text-cranleigh">Statistics</h1>
            <p class="text-sm text-slate-500">Every click on an intranet tile is counted, so you can see what people use most.</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <select wire:model.live="period" aria-label="Period" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
                @foreach ($periods as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            <select wire:model.live="pageKey" aria-label="Page" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="">All pages</option>
                @foreach ($pages as $option)
                    <option value="{{ $option->key() }}">{{ $option->label() }}{{ $option instanceof \App\Models\SubPage ? ' (sub-page)' : '' }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <div class="rounded-lg bg-cranleigh p-5 text-white shadow-sm">
            <p class="text-xs uppercase tracking-wider text-cranleigh-chalk-lane">Total clicks</p>
            <p class="mt-1 text-3xl font-semibold">{{ number_format($total) }}</p>
        </div>
        @foreach ($audiences as $option)
            <button type="button" wire:click="$set('pageKey', '{{ $pageKey === $option->key() ? '' : $option->key() }}')"
                    @class(['cursor-pointer rounded-lg bg-white p-5 text-left shadow-sm transition hover:ring-2 hover:ring-cranleigh-gold', 'ring-2 ring-cranleigh-gold' => $pageKey === $option->key()])>
                <p class="text-xs uppercase tracking-wider text-slate-500">{{ $option->label() }}</p>
                <p class="mt-1 text-2xl font-semibold text-cranleigh">{{ number_format($byPage[$option->key()] ?? 0) }}</p>
            </button>
        @endforeach
    </div>

    <section class="rounded-lg bg-white p-5 shadow-sm">
        <h2 class="text-xl text-cranleigh">Clicks per {{ $chartIsWeekly ? 'week' : 'day' }}</h2>
        @php($max = max($chart->max(), 1))
        <div class="mt-4 flex h-40 items-end gap-px" role="img" aria-label="Bar chart of clicks per {{ $chartIsWeekly ? 'week' : 'day' }}">
            @foreach ($chart as $date => $count)
                <div class="group relative flex h-full flex-1 items-end">
                    <div class="w-full rounded-t-sm bg-cranleigh-wey group-hover:bg-cranleigh" style="height: {{ max($count / $max * 100, $count ? 2 : 0) }}%"></div>
                    <div class="pointer-events-none absolute bottom-full left-1/2 z-10 mb-1 hidden -translate-x-1/2 whitespace-nowrap rounded bg-slate-800 px-2 py-1 text-xs text-white group-hover:block">
                        {{ $chartIsWeekly ? 'w/c ' : '' }}{{ \Carbon\Carbon::parse($date)->format('D j M') }}: {{ number_format($count) }}
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-1 flex justify-between text-xs text-slate-400">
            <span>{{ \Carbon\Carbon::parse($chart->keys()->first())->format('j M Y') }}</span>
            <span>{{ \Carbon\Carbon::parse($chart->keys()->last())->format('j M Y') }}</span>
        </div>
    </section>

    <section class="rounded-lg bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="text-xl text-cranleigh">Links by popularity</h2>
        </div>
        @include('livewire.admin.partials.popular-table', ['links' => $popular, 'total' => max($total, 1)])
    </section>
</div>
