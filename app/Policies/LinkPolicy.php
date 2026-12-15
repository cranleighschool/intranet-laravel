<?php

namespace App\Policies;

use App\Models\Link;
use App\Models\User;

/**
 * Super admins are let through by Gate::before (AppServiceProvider).
 *
 * Scoped admins can edit a link if it appears on (or could be added to) one of their schools'
 * pages, but can only add or remove tags for their own schools. They can delete a link only when
 * every page it appears on belongs to a school they manage; otherwise they just untag it.
 */
class LinkPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessAdmin();
    }

    public function create(User $user): bool
    {
        return $user->canAccessAdmin();
    }

    public function update(User $user, Link $link): bool
    {
        if (! $user->canAccessAdmin()) {
            return false;
        }

        $schools = $link->schools();

        return $schools->isEmpty() || $schools->contains(fn ($school) => $user->managesSchool($school));
    }

    public function delete(User $user, Link $link): bool
    {
        return $user->canAccessAdmin()
            && $link->schools()->every(fn ($school) => $user->managesSchool($school));
    }
}
