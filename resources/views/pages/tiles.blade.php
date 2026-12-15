<x-layouts::intranet :title="$page->label()">
    <x-tile-grid :title="$page->label()" :trail="$trail ?? null">
        @forelse ($links as $link)
            <x-tile
                :href="$link->hrefOn($page)"
                :title="$link->title"
                :icon="$link->icon_url"
                :background="$link->background_colour"
                :data-click-url="route('links.click', $link)"
                :data-page="$page->key()"
            />
        @empty
            <p class="text-slate-500">Nothing found.</p>
        @endforelse
    </x-tile-grid>
</x-layouts::intranet>
