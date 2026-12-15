<div class="space-y-8">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl text-cranleigh">Dashboard</h1>
            <p class="text-sm text-slate-500">Welcome back, {{ auth()->user()->name }}.</p>
        </div>
        <a href="{{ route('admin.links.create') }}" wire:navigate class="rounded-md bg-cranleigh px-4 py-2 text-sm font-semibold text-white hover:bg-cranleigh/90">+ New link</a>
    </div>

    <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach ([['Links', $linkCount], ['Active links', $activeLinkCount], ['Clicks (7 days)', number_format($clicksLast7)], ['Clicks (30 days)', number_format($clicksLast30)]] as [$label, $value])
            <div class="rounded-lg bg-white p-5 shadow-sm">
                <dt class="text-xs uppercase tracking-wider text-slate-500">{{ $label }}</dt>
                <dd class="mt-1 text-3xl font-semibold text-cranleigh">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>

    <section>
        <h2 class="mb-3 text-xl text-cranleigh">Pages</h2>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($audiences as $audience)
                <div class="rounded-lg bg-white p-5 shadow-sm">
                    <p class="font-semibold text-cranleigh">{{ $audience->label() }}</p>
                    <p class="text-sm text-slate-500">{{ $linksPerAudience[$audience->value] ?? 0 }} links · {{ number_format($byPage[$audience->key()] ?? 0) }} clicks (30 days)</p>
                    <div class="mt-3 flex gap-3 text-sm">
                        <a href="{{ $audience->url() }}" class="text-cranleigh-clay hover:underline" target="_blank">View page</a>
                        @if (auth()->user()->managesPage($audience))
                            <a href="{{ route('admin.pages.order', $audience) }}" wire:navigate class="text-cranleigh-clay hover:underline">Reorder</a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        @if ($subPages->isNotEmpty())
            <h3 class="mb-3 mt-6 text-sm font-semibold uppercase tracking-wider text-slate-500">Sub-pages</h3>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($subPages as $subPage)
                    <div @class(['rounded-lg bg-white p-5 shadow-sm', 'opacity-60' => ! $subPage->is_active])>
                        <p class="font-semibold text-cranleigh">{{ $subPage->title }}</p>
                        <p class="text-sm text-slate-500">{{ $subPage->schoolLabel() }} · {{ $subPage->placements_count }} links · {{ number_format($byPage[$subPage->key()] ?? 0) }} clicks (30 days)</p>
                        <div class="mt-3 flex gap-3 text-sm">
                            @if ($subPage->is_active)
                                <a href="{{ $subPage->url() }}" class="text-cranleigh-clay hover:underline" target="_blank">View page</a>
                            @endif
                            @if (auth()->user()->managesPage($subPage))
                                <a href="{{ route('admin.sub-pages.order', $subPage) }}" wire:navigate class="text-cranleigh-clay hover:underline">Reorder</a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <section class="rounded-lg bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <h2 class="text-xl text-cranleigh">Most popular (30 days)</h2>
            <a href="{{ route('admin.statistics') }}" wire:navigate class="text-sm text-cranleigh-clay hover:underline">All statistics →</a>
        </div>
        @include('livewire.admin.partials.popular-table', ['links' => $popular, 'total' => max($clicksLast30, 1)])
    </section>
</div>
