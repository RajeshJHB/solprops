<?php

namespace App\Support;

use App\Enums\PersonTitle;

class PersonName
{
    public static function format(
        string $firstName,
        string $surname,
        ?string $middleName = null,
        PersonTitle|string|null $title = null,
    ): string {
        $parts = array_values(array_filter([
            $title instanceof PersonTitle ? $title->value : $title,
            $firstName,
            filled($middleName) ? $middleName : null,
            $surname,
        ], fn (?string $part): bool => filled($part)));

        return implode(' ', $parts);
    }
}
