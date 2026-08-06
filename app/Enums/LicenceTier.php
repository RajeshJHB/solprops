<?php

namespace App\Enums;

enum LicenceTier: string
{
    case One = '1';
    case Five = '5';
    case Ten = '10';
    case Fifty = '50';
    case Hundred = '100';
    case FiveHundred = '500';
    case Thousand = '1000';
    case Unlimited = 'unlimited';

    public function maxActiveRentals(): ?int
    {
        return match ($this) {
            self::One => 1,
            self::Five => 5,
            self::Ten => 10,
            self::Fifty => 50,
            self::Hundred => 100,
            self::FiveHundred => 500,
            self::Thousand => 1000,
            self::Unlimited => null,
        };
    }

    /** @deprecated Use maxActiveRentals() */
    public function maxProperties(): ?int
    {
        return $this->maxActiveRentals();
    }

    public function label(): string
    {
        return match ($this) {
            self::One => '1 active rental ID',
            self::Five => '5 active rental IDs',
            self::Ten => '10 active rental IDs',
            self::Fifty => '50 active rental IDs',
            self::Hundred => '100 active rental IDs',
            self::FiveHundred => '500 active rental IDs',
            self::Thousand => '1 000 active rental IDs',
            self::Unlimited => 'Unlimited',
        };
    }

    public static function default(): self
    {
        return self::One;
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $tier): array => [
                'value' => $tier->value,
                'label' => $tier->label(),
            ],
            self::cases()
        );
    }
}
