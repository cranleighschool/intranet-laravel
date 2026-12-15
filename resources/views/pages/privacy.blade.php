<x-layouts::intranet title="Privacy notice">
    <article class="bg-white p-6 rounded-lg shadow-md max-w-3xl mx-auto">
        <header class="entry-header mb-4 text-center">
            <h2 class="text-2xl">Privacy notice</h2>
        </header>

        {{-- The notice is kept as Markdown so it can be reviewed and edited without touching the layout. --}}
        <div class="markdown">
            {!! Str::markdown(file_get_contents(resource_path('markdown/privacy-notice.md'))) !!}
        </div>
    </article>
</x-layouts::intranet>
