<?php

namespace App\Enums;

enum LeaseEndReason: string
{
    case LeaseEnded = 'lease_ended';
    case PrematureCancellation = 'premature_cancellation';
    case MonthToMonthEnded = 'month_to_month_ended';

    public function label(): string
    {
        return match ($this) {
            self::LeaseEnded => 'Lease ended',
            self::PrematureCancellation => 'Premature cancellation',
            self::MonthToMonthEnded => 'Month to month ended',
        };
    }
}
