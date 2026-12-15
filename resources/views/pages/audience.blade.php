<x-layouts::intranet :title="$audience->label()">
    <x-tile-grid :title="$audience->label()">
        @forelse ($links as $link)
            <x-tile
                :href="$link->url"
                :title="$link->title"
                :icon="$link->icon_url"
                :background="$link->background_colour"
                :data-click-url="route('links.click', $link)"
                :data-audience="$audience->value"
            />
        @empty
            <p class="text-slate-500">Nothing found.</p>
        @endforelse
    </x-tile-grid>
</x-layouts::intranet>
