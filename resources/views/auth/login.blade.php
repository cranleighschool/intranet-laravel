<x-layouts::intranet title="Sign in">
    <div class="mx-auto max-w-md bg-white p-8 rounded-lg shadow-md text-center space-y-6">
        <h2 class="text-2xl">Sign in</h2>

        @if (session('error'))
            <p class="rounded bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ session('error') }}</p>
        @endif

        <a href="{{ route('auth.google') }}"
           class="inline-flex items-center gap-3 rounded-md border border-gray-300 bg-white px-5 py-2.5 font-semibold text-gray-700! shadow-sm hover:bg-gray-50">
            <svg class="h-5 w-5" viewBox="0 0 48 48" aria-hidden="true"><path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.4-.4-3.5z"/><path fill="#FF3D00" d="m6.3 14.7 6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/><path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-8l-6.5 5C9.5 39.6 16.2 44 24 44z"/><path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.4-.4-3.5z"/></svg>
            Sign in with Google
        </a>

        @if (app()->isLocal())
            <form method="POST" action="{{ route('auth.local') }}" class="border-t border-dashed border-amber-400 pt-6 text-left space-y-2">
                @csrf
                <label for="user_id" class="block text-sm font-semibold text-amber-800">Local only: sign in as</label>
                <div class="flex gap-2">
                    <select id="user_id" name="user_id" class="grow rounded border border-gray-300 px-2 py-1.5 text-sm">
                        @foreach (\App\Models\User::query()->with('roles')->orderBy('name')->get() as $localUser)
                            <option value="{{ $localUser->id }}">{{ $localUser->name }} ({{ $localUser->roles->pluck('name')->join(', ') ?: 'no role' }})</option>
                        @endforeach
                    </select>
                    <button class="rounded bg-amber-500 px-3 py-1.5 text-sm font-semibold text-white hover:bg-amber-600">Go</button>
                </div>
            </form>
        @endif
    </div>
</x-layouts::intranet>
