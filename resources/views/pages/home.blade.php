<x-layouts::intranet>
    <x-tile-grid title="Cranleigh School Intranet">
        @foreach (\App\Enums\Audience::homeOrder() as $audience)
            <x-tile :href="$audience->url()" :title="$audience->label()" :image="$audience->imageUrl()"/>
        @endforeach
    </x-tile-grid>
</x-layouts::intranet>
