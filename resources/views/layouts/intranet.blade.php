@props(['title' => null])
<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ? $title.' | ' : '' }}Cranleigh Intranet</title>
    <link rel="shortcut icon" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">
    <link rel="stylesheet" href="https://use.typekit.net/vhe0aoa.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <x-google-analytics/>
</head>
<body class="intranet bg-slate-50 font-sans">

<div id="page" class="min-h-screen flex flex-col">
    <header x-data="{ open: false }" class="bg-white shadow-md relative z-50 mb-2 md:mb-5">
        <div class="w-full mx-auto py-4 relative flex justify-center items-center">
            <a href="{{ route('home') }}">
                <img src="{{ asset('images/CranleighSchoolLogo.png') }}"
                     alt="Cranleigh School logo"
                     title="Cranleigh School Intranet"
                     class="h-20 md:h-28 lg:h-32 my-4">
                <h1 aria-hidden="true" class="hidden">Cranleigh School Intranet</h1>
            </a>

            <div class="absolute right-6 top-1/2 -translate-y-1/2">
                <div class="flex items-center space-x-3 lg:space-x-5">
                    <div class="items-center space-x-3 lg:space-x-5 text-cranleigh hidden md:flex">
                        <x-social-links/>
                    </div>
                    <div class="w-px h-6 bg-gray-300 hidden md:inline-block"></div>
                    <button
                        @click="open = !open"
                        class="text-cranleigh focus:outline-hidden hover:fill-cranleigh-clay cursor-pointer"
                        aria-label="Toggle main menu"
                        :aria-expanded="open.toString()"
                        aria-controls="mobile-menu"
                    >
                        <svg x-show="!open" xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 hover:text-cranleigh-clay" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                        <svg x-show="open" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 hover:text-cranleigh-clay" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <div
                    x-show="open"
                    x-cloak
                    x-transition
                    @click.outside="open = false"
                    id="mobile-menu"
                    class="mt-2 w-56 bg-white border border-gray-200 shadow-md rounded-md z-50 absolute right-0"
                >
                    <nav class="flex flex-col p-4 text-cranleigh font-medium" aria-label="Main menu">
                        @foreach ([\App\Enums\Audience::SeniorPupils, \App\Enums\Audience::SeniorStaff, \App\Enums\Audience::PrepPupils, \App\Enums\Audience::PrepStaff] as $menuAudience)
                            <a href="{{ $menuAudience->url() }}" class="cran-drop-menu">{{ $menuAudience->label() }}</a>
                        @endforeach
                        @can('access-admin')
                            <a href="{{ route('admin.dashboard') }}" class="cran-drop-menu border-t border-gray-200 mt-2 pt-3">Admin</a>
                        @endcan
                        <div class="flex flex-col py-4 md:hidden border-t-black border mt-4">
                            <x-social-links labelled/>
                        </div>
                    </nav>
                </div>
            </div>
        </div>
    </header>

    <main id="content" class="w-full grow p-4">
        {{ $slot }}
    </main>

    <footer class="relative bg-slate-800 text-slate-300 mt-5 pb-5">
        <div class="container">
            <div class="text-sm text-center">
                <p>If you're worried about online abuse or the way someone has been communicating online, you can make a
                    direct report to <a href="https://www.ceop.police.uk/safety-centre" target="_blank">CEOP</a>, or use the
                    School's <a href="https://raiseaconcern.cranleigh.org" target="_blank">Raise a Concern</a> feature</p>
                <a href="https://www.ceop.police.uk/safety-centre" target="_blank"><img
                        src="{{ file_exists(public_path('images/CEOP.gif')) ? asset('images/CEOP.gif') : 'https://intranet.cranleigh.org/wp-content/uploads/2016/09/CEOP.gif' }}"
                        alt="CEOP Report Abuse" class="mx-auto"></a>
                <p class="mb-0"><a href="{{ route('privacy') }}">Privacy notice</a></p>
            </div>
        </div>
        @if ($release = config('intranet.release'))
            <div class="mt-3 text-center sm:absolute sm:right-3 sm:bottom-3 sm:mt-0">
                <a href="https://github.com/{{ config('intranet.github_repository') }}/releases/tag/{{ $release }}"
                   target="_blank" title="The release that's live. See what changed in it on GitHub."
                   class="inline-block rounded-full bg-slate-700 px-2.5 py-0.5 font-mono text-xs text-slate-300 no-underline hover:bg-slate-600 hover:text-white">{{ $release }}</a>
            </div>
        @endif
    </footer>
</div>
@livewireScripts
</body>
</html>
