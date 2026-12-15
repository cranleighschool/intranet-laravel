<?php

namespace App\Enums;

enum Role: string
{
    /** Everything, including changing other people's roles. */
    case SuperAdmin = 'super-admin';

    /** Manages links for the schools they are scoped to (see School::permission()). */
    case Admin = 'admin';

    case Staff = 'staff';
    case Pupil = 'pupil';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Admin => 'Admin',
            self::Staff => 'Staff',
            self::Pupil => 'Pupil',
        };
    }
}
