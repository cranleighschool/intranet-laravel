<div class="space-y-6">
    <div>
        <a href="{{ route('admin.sub-pages.index') }}" wire:navigate class="text-sm text-cranleigh-clay hover:underline">← All sub-pages</a>
        <h1 class="mt-1 text-3xl text-cranleigh">{{ $subPage ? 'Edit '.$subPage->title : 'New sub-page' }}</h1>
    </div>

    <form wire:submit="save" class="max-w-2xl space-y-6 rounded-lg bg-white p-6 shadow-sm">
        <div>
            <label for="title" class="block text-sm font-semibold">Title</label>
            <input id="title" type="text" wire:model.live.debounce.250ms="title" maxlength="60" required
                   class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2">
            <p class="mt-1 text-xs text-slate-500">Shown as the page heading, for example "e-safety resources" or "Recruitment hub".</p>
            @error('title') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="slug" class="block text-sm font-semibold">Web address</label>
            <div class="mt-1 flex items-center rounded-md border border-slate-300 focus-within:ring-2 focus-within:ring-cranleigh/30">
                <span class="shrink-0 whitespace-nowrap pl-3 font-mono text-sm text-slate-500">{{ url('/') }}/</span>
                <input id="slug" type="text" wire:model.blur="slug" maxlength="80" required
                       class="w-full rounded-r-md border-0 py-2 pr-3 font-mono text-sm focus:ring-0">
            </div>
            @if ($subPage && $subPage->slug !== $slug)
                <p class="mt-1 text-xs text-amber-700">Changing the address breaks any bookmarks to the old one.</p>
            @endif
            @error('slug') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="school" class="block text-sm font-semibold">School</label>
            <select id="school" wire:model="school" class="mt-1 rounded-md border border-slate-300 px-3 py-2 text-sm">
                @foreach ($schoolOptions as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-slate-500">Admins of this school can edit the sub-page and its links.</p>
            @error('school') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>

        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" wire:model="is_active">
            Visible on the intranet
        </label>

        <div class="flex items-center gap-3 border-t border-slate-100 pt-6">
            <button type="submit" class="cursor-pointer rounded-md bg-cranleigh px-5 py-2 text-sm font-semibold text-white hover:bg-cranleigh/90" wire:loading.attr="disabled">
                {{ $subPage ? 'Save changes' : 'Create sub-page' }}
            </button>
            <a href="{{ route('admin.sub-pages.index') }}" wire:navigate class="text-sm text-slate-600 hover:underline">Cancel</a>
        </div>
    </form>
</div>
