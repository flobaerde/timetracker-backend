<?php

namespace App\Enums;

enum UserRole: string
{
    case SUPERADMIN = 'superadmin';
    case ADMIN = 'admin';
    case USER = 'user';
    case GUEST = 'guest';

    public function label(): string
    {
        return match($this) {
            self::SUPERADMIN => 'Super-Administrator',
            self::ADMIN => 'Administrator',
            self::USER => 'Benutzer',
            self::GUEST => 'Gast',
        };
    }
}
