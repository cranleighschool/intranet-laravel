@props(['title'])

<div class="space-y-8">
    <article class="bg-white p-6 rounded-lg shadow-md">
        <header class="entry-header mb-4 text-center">
            <h2 class="text-2xl">{{ $title }}</h2>
        </header>

        <div class="flex flex-wrap justify-center gap-6 2xl:gap-10 mt-4">
            {{ $slot }}
        </div>
    </article>
</div>
