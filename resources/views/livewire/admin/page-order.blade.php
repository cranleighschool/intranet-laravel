<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl text-cranleigh">{{ $page->label() }}</h1>
            <p class="text-sm text-slate-500">Drag the tiles into the order you want. Changes save straight away.</p>
        </div>
        <div class="flex items-center gap-4 text-sm font-medium">
            @if ($page instanceof \App\Models\SubPage)
                <a href="{{ route('admin.sub-pages.edit', $page) }}" wire:navigate class="text-cranleigh-clay hover:underline">Sub-page settings</a>
                <a href="{{ route('admin.links.create', ['page' => $page->key()]) }}" wire:navigate class="text-cranleigh-clay hover:underline">Add a link</a>
            @endif
            <a href="{{ $page->url() }}" target="_blank" class="text-cranleigh-clay hover:underline">View page ↗</a>
        </div>
    </div>

    <div class="intranet rounded-lg bg-white p-6 shadow-sm">
        @if ($placements->isEmpty())
            <p class="py-10 text-center text-slate-500">No links are on {{ $page->label() }} yet.</p>
        @else
            <div wire:sort="sort" class="flex flex-wrap justify-center gap-6">
                @foreach ($placements as $placement)
                    <div wire:key="placement-{{ $placement->id }}" wire:sort:item="{{ $placement->id }}"
                         @class(['group relative cursor-grab active:cursor-grabbing', 'opacity-40' => ! $placement->link->is_active])>
                        <x-tile href="#" onclick="return false" draggable="false" class="pointer-events-none"
                                :title="$placement->link->title" :icon="$placement->link->icon_url" :background="$placement->link->background_colour"/>
                        <span class="absolute left-2 top-2 rounded bg-white/90 px-1.5 text-xs font-semibold text-cranleigh">{{ $loop->iteration }}</span>
                        @if ($placement->link->opensSubPage)
                            <span class="absolute left-2 top-8 rounded bg-white/90 px-1.5 text-xs font-semibold text-cranleigh">Opens {{ $placement->link->opensSubPage->title }}</span>
                        @endif
                        @unless ($placement->link->is_active)
                            <span class="absolute right-2 top-2 rounded bg-amber-100 px-1.5 text-xs font-semibold text-amber-800">Hidden</span>
                        @endunless
                        <div wire:sort:ignore class="absolute bottom-12 right-2 hidden gap-1 group-hover:flex">
                            <a href="{{ route('admin.links.edit', $placement->link_id) }}" wire:navigate class="rounded bg-white px-2 py-1 text-xs font-semibold text-cranleigh! shadow">Edit</a>
                            <button type="button" wire:click="removeFromPage({{ $placement->id }})"
                                    wire:confirm="Remove {{ $placement->link->title }} from {{ $page->label() }}? It stays on any other pages."
                                    class="cursor-pointer rounded bg-white px-2 py-1 text-xs font-semibold text-red-700 shadow">Remove</button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
