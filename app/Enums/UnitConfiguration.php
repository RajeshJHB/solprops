<?php

namespace App\Enums;

enum UnitConfiguration: string
{
    case Single = 'single';
    case Multiple = 'multiple';

    public function label(): string
    {
        return match ($this) {
            self::Single => 'Single unit',
            self::Multiple => 'Multiple units',
        };
    }
}
