<x-layouts::intranet title="Page not found">
    <article class="bg-white rounded-lg shadow-md max-w-3xl mx-auto px-6 py-10 md:py-14 text-center">
        <p class="text-sm font-semibold uppercase tracking-[0.25em] text-cranleigh-clay m-0">Page not found</p>

        <p aria-hidden="true" class="font-heading text-8xl md:text-9xl leading-none text-cranleigh my-4">404</p>
        <div class="mx-auto h-1 w-16 rounded-full bg-cranleigh-gold"></div>

        <h2 class="text-2xl md:text-3xl text-cranleigh mt-8">Sorry, we can't find that page</h2>

        <p class="text-slate-600 max-w-xl mx-auto">
            The address may have been mistyped, or the page may have moved. Some pages from the old intranet,
            such as policies and IT forms, are no longer here.
        </p>

        <p class="font-semibold text-cranleigh mb-4">Where would you like to go?</p>

        <nav aria-label="Intranet pages" class="grid grid-cols-2 md:grid-cols-4 gap-3 md:gap-4 max-w-2xl mx-auto">
            @foreach (\App\Enums\Audience::homeOrder() as $audience)
                <a href="{{ $audience->url() }}"
                   class="block rounded-t-lg overflow-hidden shadow-md bg-cranleigh text-white hover:bg-cranleigh-clay hover:shadow-lg hover:scale-[1.03] transition-all duration-300 ease-in-out">
                    <span class="block px-3 pt-5 pb-4 font-semibold">{{ $audience->label() }}</span>
                    <span class="block h-2 bg-cranleigh-gold"></span>
                </a>
            @endforeach
        </nav>

        <p class="text-sm text-slate-500 mt-10 mb-0">
            <a href="{{ route('home') }}" class="font-semibold hover:underline">Go to the home page</a>
            <span aria-hidden="true" class="mx-2">·</span>
            Think something's missing?
            <a href="https://servicedesk.cranleigh.org/tas/public/login/saml" class="hover:underline">Submit a ticket to IT</a>
        </p>
    </article>
</x-layouts::intranet>
