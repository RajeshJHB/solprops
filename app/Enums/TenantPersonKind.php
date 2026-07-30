<?php

namespace App\Enums;

enum TenantPersonKind: string
{
    case Contact = 'contact';
    case Occupant = 'occupant';

    public function label(): string
    {
        return match ($this) {
            self::Contact => 'Contact',
            self::Occupant => 'Occupant',
        };
    }
}
