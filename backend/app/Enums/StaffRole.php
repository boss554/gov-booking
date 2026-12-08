<?php

namespace App\Enums;

enum StaffRole: string
{
    case Scanner = 'scanner';
    case Admin = 'admin';
    case Superadmin = 'superadmin';

    /** Where the staff login sends this role. */
    public function home(): string
    {
        return $this === self::Scanner ? '/scanner' : '/admin';
    }
}
