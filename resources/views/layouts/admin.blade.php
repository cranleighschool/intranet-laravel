<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ isset($title) ? $title.' · ' : '' }}Intranet Admin · Cranleigh</title>
    <link rel="shortcut icon" href="{{ asset('favicon.png') }}">
    <link rel="stylesheet" href="https://use.typekit.net/vhe0aoa.css">
    @vite(['resources/css/app.css'])
    @livewireStyles
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-800 antialiased">
@php
    $user = auth()->user();
    $navItems = [
        ['Dashboard', 'admin.dashboard', [], 'admin.dashboard'],
        ['Links', 'admin.links.index', [], 'admin.links.*'],
        ['Sub-pages', 'admin.sub-pages.index', [], 'admin.sub-pages.*'],
        ['Statistics', 'admin.statistics', [], 'admin.statistics'],
    ];
@endphp

<div class="flex min-h-screen">
    <aside class="hidden w-64 shrink-0 flex-col bg-cranleigh text-white md:flex">
        <a href="{{ route('admin.dashboard') }}" class="block px-6 py-6">
            <span class="font-heading text-xl tracking-wide">Cranleigh <span class="text-cranleigh-gold">Intranet</span></span>
            <span class="mt-1 block text-xs uppercase tracking-widest text-cranleigh-chalk-lane/70">Admin</span>
        </a>

        <nav class="flex-1 space-y-6 px-3 text-sm" aria-label="Admin">
            <div class="space-y-1">
                @foreach ($navItems as [$label, $route, $params, $pattern])
                    <a href="{{ route($route, $params) }}" wire:navigate
                       @class(['block rounded px-3 py-2 transition', 'bg-white/10 text-white font-semibold' => request()->routeIs($pattern), 'text-cranleigh-chalk-lane hover:bg-white/5 hover:text-white' => ! request()->routeIs($pattern)])>
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <div class="space-y-1">
                <p class="px-3 text-xs uppercase tracking-widest text-cranleigh-gold">Page order</p>
                @foreach ($user->managedAudiences() as $navAudience)
                    @php($active = request()->routeIs('admin.pages.order') && request()->route('audience') === $navAudience->value)
                    <a href="{{ route('admin.pages.order', $navAudience) }}" wire:navigate
                       @class(['block rounded px-3 py-2 transition', 'bg-white/10 text-white font-semibold' => $active, 'text-cranleigh-chalk-lane hover:bg-white/5 hover:text-white' => ! $active])>
                        {{ $navAudience->label() }}
                    </a>
                @endforeach
            </div>

            @can('manage-users')
                <div class="space-y-1">
                    <p class="px-3 text-xs uppercase tracking-widest text-cranleigh-gold">Super admin</p>
                    <a href="{{ route('admin.users') }}" wire:navigate
                       @class(['block rounded px-3 py-2 transition', 'bg-white/10 text-white font-semibold' => request()->routeIs('admin.users'), 'text-cranleigh-chalk-lane hover:bg-white/5 hover:text-white' => ! request()->routeIs('admin.users')])>
                        Users &amp; roles
                    </a>
                    <a href="{{ route('admin.system') }}" wire:navigate
                       @class(['block rounded px-3 py-2 transition', 'bg-white/10 text-white font-semibold' => request()->routeIs('admin.system'), 'text-cranleigh-chalk-lane hover:bg-white/5 hover:text-white' => ! request()->routeIs('admin.system')])>
                        System
                    </a>
                </div>
            @endcan
        </nav>

        <div class="border-t border-white/10 px-6 py-4 text-sm">
            <p class="font-semibold">{{ $user->name }}</p>
            <p class="text-xs text-cranleigh-chalk-lane/80">
                {{ $user->isSuperAdmin() ? 'Super Admin' : 'Admin: '.$user->managedSchools()->map->label()->join(' & ') }}
            </p>
            <div class="mt-3 flex gap-4 text-xs">
                <a href="{{ route('home') }}" class="text-cranleigh-gold hover:underline">View intranet</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="text-cranleigh-gold hover:underline cursor-pointer">Log out</button>
                </form>
            </div>
        </div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        {{-- Small screens: a simple top bar instead of the sidebar --}}
        <header class="flex items-center justify-between bg-cranleigh px-4 py-3 text-white md:hidden">
            <a href="{{ route('admin.dashboard') }}" class="font-heading">Intranet <span class="text-cranleigh-gold">Admin</span></a>
            <nav class="flex gap-3 text-sm">
                <a href="{{ route('admin.links.index') }}">Links</a>
                <a href="{{ route('admin.statistics') }}">Stats</a>
            </nav>
        </header>

        <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-8 md:px-8">
            {{ $slot }}
        </main>

        @if (config('intranet.release'))
            <footer class="px-4 pb-4 text-right md:px-8">
                <x-release-badge />
            </footer>
        @endif
    </div>
</div>

<div x-data="{ message: null, timer: null }"
     x-on:notify.window="message = $event.detail.message ?? $event.detail[0]?.message; clearTimeout(timer); timer = setTimeout(() => message = null, 3000)"
     x-show="message" x-cloak x-transition
     class="fixed bottom-6 right-6 z-50 rounded-md bg-cranleigh px-4 py-3 text-sm text-white shadow-lg" role="status">
    <span x-text="message"></span>
</div>

@if (session('status'))
    <div x-data x-init="$nextTick(() => $dispatch('notify', { message: @js(session('status')) }))"></div>
@endif

@livewireScripts
</body>
</html>
