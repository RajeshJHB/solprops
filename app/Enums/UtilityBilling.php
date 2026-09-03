<?php

namespace App\Enums;

enum UtilityBilling: string
{
    case Prepaid = 'prepaid';
    case Postpaid = 'postpaid';

    public function label(): string
    {
        return match ($this) {
            self::Prepaid => 'PrePaid',
            self::Postpaid => 'PostPaid',
        };
    }
}
