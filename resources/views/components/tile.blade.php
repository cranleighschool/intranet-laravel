@props([
    'href',
    'title',
    'image' => null,
    'icon' => null,
    'background' => \App\Models\Link::DEFAULT_BACKGROUND,
])

{{-- Markup and classes copied from the WordPress theme (page-tiles.php). The background colour is a
     CSS variable so the clay hover colour still applies. --}}
<a href="{{ $href }}"
   style="--tile-bg: {{ $background }}"
   {{ $attributes->class('w-[260px] block rounded-t-xl overflow-hidden shadow-md text-white bg-(--tile-bg) hover:brightness-105 hover:bg-cranleigh-clay transition-all duration-300 ease-in-out hover:shadow-lg hover:scale-[1.03] transform') }}>
    <div class="aspect-[16/8] flex flex-col justify-between">
        <div class="grow flex items-center justify-center">
            @if ($image)
                <img src="{{ $image }}" alt="" class="w-full object-cover"/>
            @elseif ($icon)
                <img src="{{ $icon }}" alt="" class="h-16"/>
            @endif
        </div>

        <div class="text-center text-lg px-2 py-2 bg-cranleigh-gold font-semibold text-nowrap">
            {{ $title }}
        </div>
    </div>
</a>
