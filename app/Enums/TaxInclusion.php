<?php

namespace App\Enums;

enum TaxInclusion: string
{
    case Included = 'included';
    case Excluded = 'excluded';

    public function label(): string
    {
        return match ($this) {
            self::Included => 'Included in amounts',
            self::Excluded => 'Excluded from amounts',
        };
    }
}
