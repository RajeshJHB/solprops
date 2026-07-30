<?php

namespace App\Enums;

enum PersonTitle: string
{
    case Mr = 'Mr';
    case Ms = 'Ms';
    case Mrs = 'Mrs';
    case Miss = 'Miss';
    case Dr = 'Dr';
    case Prof = 'Prof';
    case Rev = 'Rev';

    public function label(): string
    {
        return $this->value;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
