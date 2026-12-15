<?php

namespace App\Models;

use App\Contracts\TilePage;
use App\Enums\Audience;
use App\Enums\Role;
use App\Enums\School;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\CausesActivity;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'google_id', 'avatar', 'last_login_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use CausesActivity, HasFactory, HasRoles, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * @return Attribute<string, string>
     */
    protected function email(): Attribute
    {
        return Attribute::make(set: fn (string $value) => strtolower(trim($value)));
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(Role::SuperAdmin->value);
    }

    /**
     * Schools whose links this user may manage. Super admins manage every school.
     *
     * @return Collection<int, School>
     */
    public function managedSchools(): Collection
    {
        if ($this->isSuperAdmin()) {
            return collect(School::all());
        }

        if (! $this->hasRole(Role::Admin->value)) {
            return collect();
        }

        return collect(School::all())
            ->filter(fn (School $school) => $this->hasPermissionTo($school->permission()))
            ->values();
    }

    public function managesSchool(School $school): bool
    {
        return $this->managedSchools()->contains($school);
    }

    public function managesAudience(Audience $audience): bool
    {
        return $this->managesSchool($audience->school());
    }

    /**
     * A page belongs to one school, or (for a shared sub-page) to both; managing either is enough.
     */
    public function managesPage(TilePage $page): bool
    {
        return collect($page->schools())->contains(fn (School $school) => $this->managesSchool($school));
    }

    /**
     * @return list<Audience>
     */
    public function managedAudiences(): array
    {
        return array_values(array_filter(Audience::cases(), fn (Audience $a) => $this->managesAudience($a)));
    }

    public function canAccessAdmin(): bool
    {
        return $this->managedSchools()->isNotEmpty();
    }

    public function initials(): string
    {
        return Str::of($this->name)->explode(' ')->take(2)->map(fn (string $word) => Str::substr($word, 0, 1))->implode('');
    }
}
