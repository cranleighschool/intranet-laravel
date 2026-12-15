<?php

namespace App\Livewire\Admin;

use App\Enums\Role;
use App\Enums\School;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Super admins only: who is staff or pupil, and who can administer which school.
 *
 * Every user has one type role (staff or pupil). On top of that they may be an admin, scoped to
 * one or both schools by permission, or a super admin.
 */
#[Layout('layouts::admin')]
#[Title('Users & roles')]
class Users extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $filter = '';

    public ?int $editingId = null;

    public string $type = 'staff';

    /** '', 'admin' or 'super-admin' */
    public string $access = '';

    /** @var list<string> school values */
    public array $schools = [];

    public string $newName = '';

    public string $newEmail = '';

    public function mount(): void
    {
        $this->authorize('manage-users');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    public function edit(int $userId): void
    {
        $this->authorize('manage-users');

        $user = User::query()->findOrFail($userId);

        $this->editingId = $user->id;
        $this->type = $user->hasRole(Role::Pupil->value) ? Role::Pupil->value : Role::Staff->value;
        $this->access = match (true) {
            $user->hasRole(Role::SuperAdmin->value) => Role::SuperAdmin->value,
            $user->hasRole(Role::Admin->value) => Role::Admin->value,
            default => '',
        };
        $this->schools = collect(School::cases())
            ->filter(fn (School $school) => $user->hasDirectPermission($school->permission()))
            ->map->value->values()->all();
        $this->resetValidation();
    }

    public function cancel(): void
    {
        $this->editingId = null;
    }

    public function save(): void
    {
        $this->authorize('manage-users');

        $this->validate([
            'type' => ['required', Rule::in([Role::Staff->value, Role::Pupil->value])],
            'access' => ['nullable', Rule::in(['', Role::Admin->value, Role::SuperAdmin->value])],
            'schools' => [Rule::requiredIf($this->access === Role::Admin->value), 'array'],
            'schools.*' => [Rule::enum(School::class)],
        ], ['schools.required' => 'Choose at least one school for an admin.']);

        $user = User::query()->findOrFail($this->editingId);

        if ($user->is(auth()->user()) && $this->access !== Role::SuperAdmin->value) {
            $this->addError('access', 'You cannot remove your own super admin access. Ask another super admin.');

            return;
        }

        $user->syncRoles(array_filter([$this->type, $this->access]));
        $user->syncPermissions($this->access === Role::Admin->value
            ? array_map(fn (string $school) => School::from($school)->permission(), $this->schools)
            : []);

        activity()->performedOn($user)->withProperties([
            'roles' => $user->getRoleNames(),
            'permissions' => $user->getPermissionNames(),
        ])->log('roles updated');

        $this->editingId = null;
        $this->dispatch('notify', message: 'Updated '.$user->name.'.');
    }

    /**
     * Set someone up before they first sign in (they are matched by email).
     */
    public function addUser(): void
    {
        $this->authorize('manage-users');

        $this->newEmail = strtolower(trim($this->newEmail));

        $this->validate([
            'newName' => ['required', 'string', 'max:255'],
            'newEmail' => ['required', 'email', 'ends_with:@'.config('intranet.google_domain'), Rule::unique('users', 'email')],
        ], [], ['newName' => 'name', 'newEmail' => 'email']);

        $user = User::query()->create(['name' => $this->newName, 'email' => $this->newEmail]);
        $user->assignRole(Role::Staff->value);

        $this->reset('newName', 'newEmail');
        $this->search = $user->email;
        $this->edit($user->id);
    }

    public function render(): View
    {
        $users = User::query()
            ->with(['roles', 'permissions'])
            ->when($this->search !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where('name', 'like', '%'.$this->search.'%')
                ->orWhere('email', 'like', '%'.$this->search.'%')))
            ->when($this->filter === 'admins', fn (Builder $q) => $q->role([Role::Admin->value, Role::SuperAdmin->value]))
            ->when(in_array($this->filter, [Role::Staff->value, Role::Pupil->value]), fn (Builder $q) => $q->role($this->filter))
            ->orderBy('name')
            ->paginate(25);

        return view('livewire.admin.users', [
            'users' => $users,
            'allSchools' => School::cases(),
        ]);
    }
}
