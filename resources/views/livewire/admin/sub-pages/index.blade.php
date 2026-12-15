<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl text-cranleigh">Sub-pages</h1>
            <p class="max-w-2xl text-sm text-slate-500">
                Extra pages of tiles, such as e-safety resources. Add a tile that opens the sub-page to one of the main pages,
                then put links on the sub-page itself.
            </p>
        </div>
        @can('create', \App\Models\SubPage::class)
            <a href="{{ route('admin.sub-pages.create') }}" wire:navigate class="rounded-md bg-cranleigh px-4 py-2 text-sm font-semibold text-white hover:bg-cranleigh/90">+ New sub-page</a>
        @endcan
    </div>

    <div class="overflow-x-auto rounded-lg bg-white shadow-sm">
        <table class="w-full text-sm">
            <thead class="border-b border-slate-100 text-left text-xs uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-4 py-3">Sub-page</th>
                    <th class="px-4 py-3">School</th>
                    <th class="px-4 py-3 text-right">Links on it</th>
                    <th class="px-4 py-3">Opened from</th>
                    <th class="px-4 py-3"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($subPages as $subPage)
                    <tr wire:key="sub-page-{{ $subPage->id }}" @class(['opacity-60' => ! $subPage->is_active])>
                        <td class="px-4 py-3">
                            <p class="font-medium">
                                {{ $subPage->title }}
                                @unless ($subPage->is_active)<span class="ml-1 rounded bg-amber-100 px-1.5 text-xs font-semibold text-amber-800">Hidden</span>@endunless
                            </p>
                            @if ($subPage->is_active)
                                <a href="{{ $subPage->url() }}" target="_blank" class="text-xs text-cranleigh-clay hover:underline">/{{ $subPage->slug }} ↗</a>
                            @else
                                <p class="text-xs text-slate-500">/{{ $subPage->slug }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ $subPage->schoolLabel() }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $subPage->placements_count }}</td>
                        <td class="px-4 py-3">
                            @forelse ($subPage->tilesOpeningIt as $tile)
                                <div class="flex flex-wrap items-center gap-1">
                                    <span class="text-xs text-slate-600">{{ $tile->title }} on</span>
                                    <x-page-badges :pages="$tile->pages()"/>
                                </div>
                            @empty
                                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">No tile opens it yet</span>
                            @endforelse
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            @can('update', $subPage)
                                <a href="{{ route('admin.sub-pages.order', $subPage) }}" wire:navigate class="font-medium text-cranleigh-clay hover:underline">Tiles</a>
                                <a href="{{ route('admin.sub-pages.edit', $subPage) }}" wire:navigate class="ml-3 font-medium text-cranleigh-clay hover:underline">Settings</a>
                            @endcan
                            @can('delete', $subPage)
                                @if ($subPage->tiles_opening_it_count)
                                    <span class="ml-3 cursor-not-allowed font-medium text-slate-400" title="Change the tiles that open this sub-page first">Delete</span>
                                @else
                                    <button type="button" wire:click="delete({{ $subPage->id }})"
                                            wire:confirm="Delete {{ $subPage->title }}? Its links stay, but are taken off this page."
                                            class="ml-3 cursor-pointer font-medium text-red-700 hover:underline">Delete</button>
                                @endif
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">No sub-pages yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
