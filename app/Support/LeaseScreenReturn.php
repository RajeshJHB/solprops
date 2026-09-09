<?php

namespace App\Support;

use Illuminate\Http\Request;

class LeaseScreenReturn
{
    public const RENTAL_IDS = 'rental-ids';

    public static function fromRequest(Request $request): ?string
    {
        return $request->input('from') === self::RENTAL_IDS
            ? self::RENTAL_IDS
            : null;
    }

    /**
     * @return array<string, string>
     */
    public static function query(?string $from): array
    {
        return $from === self::RENTAL_IDS
            ? ['from' => self::RENTAL_IDS]
            : [];
    }

    public static function backUrl(?string $from): string
    {
        return $from === self::RENTAL_IDS
            ? route('property-details.rental-ids')
            : route('property-details.index');
    }

    /**
     * @param  array<string, mixed>  $parameters
     * @return array<string, mixed>
     */
    public static function withQuery(?string $from, array $parameters = []): array
    {
        return [...$parameters, ...self::query($from)];
    }
}
