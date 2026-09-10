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

    public function chargedAmount(?float $submittedCharged, float $calculated): float
    {
        return match ($this) {
            self::Prepaid => 0.0,
            self::Postpaid => $submittedCharged ?? $calculated,
        };
    }
}
