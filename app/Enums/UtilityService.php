<?php

namespace App\Enums;

enum UtilityService: string
{
    case Electricity = 'electricity';
    case Water = 'water';
    case Gas = 'gas';

    public function label(): string
    {
        return match ($this) {
            self::Electricity => 'Electricity',
            self::Water => 'Water',
            self::Gas => 'Gas',
        };
    }
}
