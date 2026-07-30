<?php

namespace App\Enums;

enum IdDocumentType: string
{
    case NationalId = 'national_id';
    case Passport = 'passport';
    case DriversLicence = 'drivers_licence';
    case Asylum = 'asylum';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::NationalId => 'National ID',
            self::Passport => 'Passport',
            self::DriversLicence => "Driver's licence",
            self::Asylum => 'Asylum / permit',
            self::Other => 'Other',
        };
    }
}
