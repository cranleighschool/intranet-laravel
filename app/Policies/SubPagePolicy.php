<?php

namespace App\Policies;

use App\Enums\School;
use App\Models\SubPage;
use App\Models\User;

/**
 * Super admins are let through by Gate::before (AppServiceProvider).
 *
 * A sub-page belongs to one school, or to both. Admins of either school can edit a shared one, but
 * only someone who manages every school it belongs to can delete it.
 */
class SubPagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessAdmin();
    }

    public function create(User $user): bool
    {
        return $user->canAccessAdmin();
    }

    public function update(User $user, SubPage $subPage): bool
    {
        return $user->managesPage($subPage);
    }

    public function delete(User $user, SubPage $subPage): bool
    {
        return collect($subPage->schools())->every(fn (School $school) => $user->managesSchool($school));
    }
}
