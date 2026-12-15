<div class="space-y-6">
    <div>
        <h1 class="text-3xl text-cranleigh">Users &amp; roles</h1>
        <p class="text-sm text-slate-500">People are added automatically the first time they sign in with Google. Admins can be scoped to the Senior School, the Prep School, or both.</p>
    </div>

    <details class="rounded-lg bg-white p-4 shadow-sm" @if($errors->hasAny(['newName', 'newEmail'])) open @endif>
        <summary class="cursor-pointer text-sm font-semibold text-cranleigh">Add someone before they sign in</summary>
        <form wire:submit="addUser" class="mt-4 flex flex-wrap items-start gap-3">
            <div>
                <input type="text" wire:model="newName" placeholder="Name" aria-label="Name" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
                @error('newName') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <input type="email" wire:model="newEmail" placeholder="{{ 'username@' . config('intranet.google_domain') }}" aria-label="Email" class="w-72 rounded-md border border-slate-300 px-3 py-2 text-sm">
                @error('newEmail') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <button class="cursor-pointer rounded-md bg-cranleigh px-4 py-2 text-sm font-semibold text-white">Add</button>
        </form>
    </details>

    <div class="flex flex-wrap gap-3 rounded-lg bg-white p-4 shadow-sm">
        <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search name or email…" aria-label="Search users"
               class="min-w-60 flex-1 rounded-md border border-slate-300 px-3 py-2 text-sm">
        <select wire:model.live="filter" aria-label="Filter users" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
            <option value="">Everyone</option>
            <option value="admins">Admins &amp; super admins</option>
            <option value="staff">Staff</option>
            <option value="pupil">Pupils</option>
        </select>
    </div>

    <div class="overflow-x-auto rounded-lg bg-white shadow-sm">
        <table class="w-full text-sm">
            <thead class="border-b border-slate-100 text-left text-xs uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-4 py-3">Person</th>
                    <th class="px-4 py-3">Type</th>
                    <th class="px-4 py-3">Admin access</th>
                    <th class="px-4 py-3">Last sign-in</th>
                    <th class="px-4 py-3"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($users as $user)
                    @php($roles = $user->roles->pluck('name'))
                    <tr wire:key="user-{{ $user->id }}">
                        <td class="px-4 py-3">
                            <p class="font-medium">{{ $user->name }}</p>
                            <p class="text-xs text-slate-500">{{ $user->email }}</p>
                        </td>
                        <td class="px-4 py-3">{{ $roles->contains('pupil') ? 'Pupil' : ($roles->contains('staff') ? 'Staff' : '—') }}</td>
                        <td class="px-4 py-3">
                            @if ($roles->contains('super-admin'))
                                <span class="rounded-full bg-cranleigh px-2 py-0.5 text-xs font-semibold text-white">Super Admin</span>
                            @elseif ($roles->contains('admin'))
                                <span class="rounded-full bg-cranleigh-gold/30 px-2 py-0.5 text-xs font-semibold text-cranleigh">
                                    Admin: {{ collect($allSchools)->filter(fn ($s) => $user->permissions->contains('name', $s->permission()))->map->label()->join(' & ') ?: 'no schools' }}
                                </span>
                            @else
                                <span class="text-slate-400">None</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-slate-500">{{ $user->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                        <td class="px-4 py-3 text-right">
                            <button type="button" wire:click="edit({{ $user->id }})" class="cursor-pointer font-medium text-cranleigh-clay hover:underline">Change</button>
                        </td>
                    </tr>
                    @if ($editingId === $user->id)
                        <tr wire:key="user-edit-{{ $user->id }}" class="bg-slate-50">
                            <td colspan="5" class="px-4 py-5">
                                <form wire:submit="save" class="grid gap-6 md:grid-cols-3">
                                    <fieldset>
                                        <legend class="text-sm font-semibold">Type</legend>
                                        @foreach (['staff' => 'Staff', 'pupil' => 'Pupil'] as $value => $label)
                                            <label class="mt-2 flex items-center gap-2 text-sm"><input type="radio" wire:model.live="type" value="{{ $value }}"> {{ $label }}</label>
                                        @endforeach
                                    </fieldset>
                                    <fieldset>
                                        <legend class="text-sm font-semibold">Admin access</legend>
                                        @foreach (['' => 'None', 'admin' => 'Admin (choose schools)', 'super-admin' => 'Super Admin (everything, including roles)'] as $value => $label)
                                            <label class="mt-2 flex items-center gap-2 text-sm"><input type="radio" wire:model.live="access" value="{{ $value }}"> {{ $label }}</label>
                                        @endforeach
                                        @error('access') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                                    </fieldset>
                                    <fieldset @disabled($access !== 'admin') @class(['opacity-40' => $access !== 'admin'])>
                                        <legend class="text-sm font-semibold">Admin of</legend>
                                        @foreach ($allSchools as $school)
                                            <label class="mt-2 flex items-center gap-2 text-sm"><input type="checkbox" wire:model="schools" value="{{ $school->value }}"> {{ $school->label() }}</label>
                                        @endforeach
                                        @error('schools') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                                    </fieldset>
                                    <div class="flex gap-3 md:col-span-3">
                                        <button class="cursor-pointer rounded-md bg-cranleigh px-4 py-2 text-sm font-semibold text-white">Save</button>
                                        <button type="button" wire:click="cancel" class="cursor-pointer text-sm text-slate-600 hover:underline">Cancel</button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    @endif
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">No one matches.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $users->links() }}
</div>
