<?php

namespace App\Enums;

enum AppRole: int
{
    case RoleManager = 1;
    case PropertyManager = 2;
    case Landlord = 3;
    case Tenant = 4;

    public function label(): string
    {
        return match ($this) {
            self::RoleManager => 'Role Manager',
            self::PropertyManager => 'Property Manager',
            self::Landlord => 'Landlord',
            self::Tenant => 'Tenant',
        };
    }
}
