<?php

namespace App\Actions\Auth;

use App\Enums\Role;
use Illuminate\Support\Str;

class ResolveNewUserRole
{
    /**
     * Pupil email addresses have a number in them (e.g. 24smithj@cranleigh.org) and staff
     * addresses usually don't. The few staff who do can be changed to Staff by a super admin.
     */
    public function __invoke(string $email): Role
    {
        return preg_match('/\d/', Str::before($email, '@'))
            ? Role::Pupil
            : Role::Staff;
    }
}
