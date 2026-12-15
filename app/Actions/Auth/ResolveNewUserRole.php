<?php

namespace App\Actions\Auth;

use App\Enums\Role;

class ResolveNewUserRole
{
    public function __invoke(string $email): Role
    {
        $pattern = config('intranet.pupil_email_pattern');

        return filled($pattern) && preg_match($pattern, strtolower($email))
            ? Role::Pupil
            : Role::Staff;
    }
}
