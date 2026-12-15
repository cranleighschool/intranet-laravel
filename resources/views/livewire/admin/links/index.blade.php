<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl text-cranleigh">Links</h1>
            <p class="text-sm text-slate-500">Each link can appear on more than one page. Tag it with every page it belongs on.</p>
        </div>
        <a href="{{ route('admin.links.create') }}" wire:navigate class="rounded-md bg-cranleigh px-4 py-2 text-sm font-semibold text-white hover:bg-cranleigh/90">+ New link</a>
    </div>

    <div class="flex flex-wrap gap-3 rounded-lg bg-white p-4 shadow-sm">
        <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search title or URL…" aria-label="Search links"
               class="min-w-60 flex-1 rounded-md border border-slate-300 px-3 py-2 text-sm">
        <select wire:model.live="onPage" aria-label="Filter by page" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
            <option value="">All pages</option>
            @foreach ($pages as $option)
                <option value="{{ $option->key() }}">{{ $option->label() }}{{ $option instanceof \App\Models\SubPage ? ' (sub-page)' : '' }}</option>
            @endforeach
            <option value="none">Not on any page</option>
        </select>
        <select wire:model.live="status" aria-label="Filter by status" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
            <option value="">Visible and hidden</option>
            <option value="active">Visible only</option>
            <option value="hidden">Hidden only</option>
        </select>
    </div>

    <div class="overflow-x-auto rounded-lg bg-white shadow-sm">
        <table class="w-full text-sm">
            <thead class="border-b border-slate-100 text-left text-xs uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-4 py-3">Link</th>
                    <th class="px-4 py-3">Pages</th>
                    <th class="px-4 py-3 text-right">Clicks<br><span class="normal-case tracking-normal">30 days / all</span></th>
                    <th class="px-4 py-3">Visible</th>
                    <th class="px-4 py-3"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($links as $link)
                    <tr wire:key="link-{{ $link->id }}" @class(['opacity-60' => ! $link->is_active])>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <span class="flex h-10 w-16 shrink-0 items-center justify-center rounded" style="background: {{ $link->background_colour }}">
                                    @if ($link->icon_url)<img src="{{ $link->icon_url }}" alt="" class="max-h-8 max-w-14">@endif
                                </span>
                                <div class="min-w-0">
                                    <p class="font-medium">{{ $link->title }}</p>
                                    @if ($link->opensSubPage)
                                        <p class="text-xs text-slate-500">Opens sub-page: {{ $link->opensSubPage->title }}</p>
                                    @else
                                        <p class="max-w-xs truncate text-xs text-slate-500" title="{{ $link->url }}">{{ $link->url }}</p>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3"><x-page-badges :pages="$link->pages()"/></td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format($link->recent_clicks_count) }} <span class="text-slate-400">/ {{ number_format($link->clicks_count) }}</span></td>
                        <td class="px-4 py-3">
                            @can('update', $link)
                                <button type="button" wire:click="toggleActive({{ $link->id }})" role="switch" aria-checked="{{ $link->is_active ? 'true' : 'false' }}" aria-label="Show {{ $link->title }}"
                                        @class(['relative inline-flex h-6 w-11 cursor-pointer items-center rounded-full transition', 'bg-emerald-500' => $link->is_active, 'bg-slate-300' => ! $link->is_active])>
                                    <span @class(['inline-block h-5 w-5 rounded-full bg-white shadow transition', 'translate-x-5' => $link->is_active, 'translate-x-0.5' => ! $link->is_active])></span>
                                </button>
                            @endcan
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            @can('update', $link)
                                <a href="{{ route('admin.links.edit', $link) }}" wire:navigate class="font-medium text-cranleigh-clay hover:underline">Edit</a>
                            @endcan
                            @can('delete', $link)
                                <button type="button" wire:click="delete({{ $link->id }})" wire:confirm="Delete {{ $link->title }} from every page? Its click statistics will be deleted too."
                                        class="ml-3 cursor-pointer font-medium text-red-700 hover:underline">Delete</button>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">No links match.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $links->links() }}
</div>
