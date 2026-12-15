@props(['title', 'trail' => null])

{{-- $trail: the pages above this one (a list of TilePage), for breadcrumbs. Only sub-pages have one. --}}

<div class="space-y-8">
    <article class="bg-white p-6 rounded-lg shadow-md">
        @isset($trail)
            <nav aria-label="Breadcrumb" class="mb-4 text-sm">
                <ol class="flex flex-wrap items-center gap-x-2 gap-y-1 text-slate-500">
                    <li><a href="{{ route('home') }}" class="hover:underline">Home</a></li>
                    @foreach ($trail as $crumb)
                        <li aria-hidden="true">›</li>
                        <li><a href="{{ $crumb->url() }}" class="hover:underline">{{ $crumb->label() }}</a></li>
                    @endforeach
                    <li aria-hidden="true">›</li>
                    <li aria-current="page" class="text-slate-700">{{ $title }}</li>
                </ol>
            </nav>
        @endisset

        <header class="entry-header mb-4 text-center">
            <h2 class="text-2xl">{{ $title }}</h2>
        </header>

        <div class="flex flex-wrap justify-center gap-6 2xl:gap-10 mt-4">
            {{ $slot }}
        </div>
    </article>
</div>
