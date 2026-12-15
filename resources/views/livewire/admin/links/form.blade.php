<div class="space-y-6">
    <div>
        <a href="{{ route('admin.links.index') }}" wire:navigate class="text-sm text-cranleigh-clay hover:underline">← All links</a>
        <h1 class="mt-1 text-3xl text-cranleigh">{{ $link ? 'Edit '.$link->title : 'New link' }}</h1>
    </div>

    <form wire:submit="save" class="grid gap-6 lg:grid-cols-[1fr_340px]">
        <div class="space-y-6 rounded-lg bg-white p-6 shadow-sm">
            <div>
                <label for="title" class="block text-sm font-semibold">Title</label>
                <input id="title" type="text" wire:model.live.debounce.250ms="title" maxlength="60" required
                       class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2">
                <p class="mt-1 text-xs text-slate-500">Shown in the gold bar. Keep it short: tiles do not wrap text.</p>
                @error('title') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>

            <fieldset>
                <legend class="text-sm font-semibold">Clicking the tile opens</legend>
                <div class="mt-2 flex flex-wrap gap-4 text-sm">
                    <label class="flex items-center gap-2"><input type="radio" wire:model.live="opens" value="url"> A web address</label>
                    <label class="flex items-center gap-2"><input type="radio" wire:model.live="opens" value="sub-page"> A sub-page of the intranet</label>
                </div>

                @if ($opens === 'sub-page')
                    <select id="opens_sub_page_id" wire:model="opens_sub_page_id" aria-label="Sub-page"
                            class="mt-3 w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Choose a sub-page…</option>
                        @foreach ($subPages as $subPage)
                            <option value="{{ $subPage->id }}">{{ $subPage->title }} (/{{ $subPage->slug }}){{ $subPage->is_active ? '' : ' (hidden)' }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-slate-500">
                        @if ($subPages->isEmpty())
                            There are no sub-pages yet. <a href="{{ route('admin.sub-pages.create') }}" wire:navigate class="text-cranleigh-clay hover:underline">Create one first</a>.
                        @else
                            The tile is hidden while its sub-page is hidden.
                        @endif
                    </p>
                    @error('opens_sub_page_id') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                @else
                    <input id="url" type="url" wire:model="url" placeholder="https://" aria-label="Web address"
                           class="mt-3 w-full rounded-md border border-slate-300 px-3 py-2 font-mono text-sm">
                    @error('url') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                @endif
            </fieldset>

            <div>
                <span class="block text-sm font-semibold">Icon / image</span>
                <div class="mt-2 flex flex-wrap items-center gap-4">
                    <input type="file" wire:model="iconUpload" accept="image/png,image/jpeg,image/gif,image/webp" aria-label="Upload icon"
                           class="text-sm file:mr-3 file:cursor-pointer file:rounded-md file:border-0 file:bg-cranleigh file:px-3 file:py-2 file:text-white">
                    @if ($link?->icon && ! $iconUpload)
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" wire:model.live="removeIcon"> Remove current icon
                        </label>
                    @endif
                </div>
                <div wire:loading wire:target="iconUpload" class="mt-1 text-xs text-slate-500">Uploading…</div>
                <p class="mt-1 text-xs text-slate-500">PNG, JPG, GIF or WebP, up to 1 MB. A transparent PNG about 64px high works best.</p>
                @error('iconUpload') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>

            <div>
                <span class="block text-sm font-semibold">Background colour</span>
                <div class="mt-2 flex flex-wrap items-center gap-2">
                    @foreach ($swatches as $name => $hex)
                        <button type="button" wire:click="$set('background_colour', '{{ $hex }}')" title="{{ $name }}" aria-label="{{ $name }}"
                                style="background: {{ $hex }}"
                                @class(['h-8 w-8 cursor-pointer rounded-full border-2', 'border-slate-900 ring-2 ring-offset-1 ring-slate-400' => strcasecmp($background_colour, $hex) === 0, 'border-white shadow' => strcasecmp($background_colour, $hex) !== 0])></button>
                    @endforeach
                    <label class="ml-2 flex items-center gap-2 text-sm">
                        <input type="color" wire:model.live="background_colour" class="h-8 w-10 cursor-pointer rounded border border-slate-300" aria-label="Custom colour">
                        <span class="font-mono text-xs">{{ strtoupper($background_colour) }}</span>
                    </label>
                </div>
                @error('background_colour') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>

            <fieldset>
                <legend class="text-sm font-semibold">Pages (tags)</legend>
                <p class="text-xs text-slate-500">The link appears on every page ticked here, and is added to the end of any new page.</p>
                @foreach ($allPages->groupBy(fn ($page) => $page instanceof \App\Models\SubPage ? 'Sub-pages' : 'Main pages') as $group => $options)
                    @if ($group === 'Sub-pages')<p class="mt-4 text-xs font-semibold uppercase tracking-wider text-slate-500">Sub-pages</p>@endif
                    <div class="mt-2 grid gap-2 sm:grid-cols-2">
                        @foreach ($options as $option)
                            @php($canManage = auth()->user()->managesPage($option))
                            <label wire:key="page-{{ $option->key() }}" @class(['flex items-center gap-2 rounded-md border px-3 py-2 text-sm', 'border-slate-200' => $canManage, 'border-dashed border-slate-200 text-slate-400' => ! $canManage])>
                                <input type="checkbox" value="{{ $option->key() }}" wire:model.live="pages" @disabled(! $canManage)>
                                {{ $option->label() }}
                                @unless ($canManage)<span class="ml-auto text-xs">({{ collect($option->schools())->map->label()->join(' & ') }} admins only)</span>@endunless
                            </label>
                        @endforeach
                    </div>
                @endforeach
                @error('pages.*') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </fieldset>

            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" wire:model.live="is_active">
                Visible on the intranet
            </label>

            <div class="flex items-center gap-3 border-t border-slate-100 pt-6">
                <button type="submit" class="cursor-pointer rounded-md bg-cranleigh px-5 py-2 text-sm font-semibold text-white hover:bg-cranleigh/90" wire:loading.attr="disabled">
                    {{ $link ? 'Save changes' : 'Create link' }}
                </button>
                <a href="{{ route('admin.links.index') }}" wire:navigate class="text-sm text-slate-600 hover:underline">Cancel</a>
            </div>
        </div>

        <aside class="space-y-3">
            <p class="text-sm font-semibold">Preview</p>
            <div class="rounded-lg bg-white p-6 shadow-sm intranet flex justify-center">
                <x-tile href="#" onclick="return false" :title="$title ?: 'Title'" :icon="$previewIcon" :background="$background_colour"/>
            </div>
            @unless ($is_active)
                <p class="text-xs text-amber-700">Hidden: this link will not be shown on any page.</p>
            @endunless
        </aside>
    </form>
</div>
