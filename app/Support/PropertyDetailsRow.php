<?php

namespace App\Support;

use App\Models\Unit;
use App\Models\UnitLease;
use Illuminate\Support\Collection;

final readonly class PropertyDetailsRow
{
    public function __construct(
        public string $buildingName,
        public string $buildingNickName,
        public string $mainAddress,
        public string $propertyName,
        public ?string $propertyUrl,
        public string $leaseIdLabel,
        public string $leaseUrl,
        public string $occupant,
        public string $status,
        public int $sortRental,
    ) {}

    public static function fromUnit(Unit $unit): self
    {
        $property = $unit->property;

        return new self(
            buildingName: $unit->buildingName(),
            buildingNickName: $unit->buildingNickName(),
            mainAddress: $unit->main_address ?: $property?->building_address ?: '—',
            propertyName: $unit->displayName(),
            propertyUrl: $property ? route('properties.units.show', [$property, $unit]) : null,
            leaseIdLabel: $unit->rentalIdDisplayLabel(),
            leaseUrl: route('units.edit', $unit),
            occupant: $unit->occupantLabel(),
            status: $unit->leaseStatusLabel(),
            sortRental: (int) ($unit->unit_custom_id ?: 0),
        );
    }

    public static function fromDeletedLease(UnitLease $lease): self
    {
        $property = $lease->property;
        $unit = $lease->unit;

        return new self(
            buildingName: $lease->propertyBuildingName() ?: $lease->propertyNickName(),
            buildingNickName: $lease->propertyNickName(),
            mainAddress: $unit?->main_address ?: $property?->building_address ?: '—',
            propertyName: $lease->unitDisplayName(),
            propertyUrl: ($property && $unit)
                ? route('properties.units.show', [$property, $unit])
                : null,
            leaseIdLabel: $lease->rentalIdLabel(),
            leaseUrl: route('property-details.rental-ids.edit', $lease),
            occupant: $lease->occupantLabel(),
            status: $lease->leaseStatusLabel(),
            sortRental: (int) $lease->rental_id,
        );
    }

    /**
     * @param  Collection<int, Unit>  $units
     * @param  Collection<int, UnitLease>  $deletedLeases
     * @return Collection<int, self>
     */
    public static function collect(
        Collection $units,
        Collection $deletedLeases,
        string $sort,
        string $direction,
    ): Collection {
        return $units
            ->map(fn (Unit $unit): self => self::fromUnit($unit))
            ->concat($deletedLeases->map(fn (UnitLease $lease): self => self::fromDeletedLease($lease)))
            ->sortBy(
                fn (self $row): string|int => $row->sortValue($sort),
                descending: $direction === 'desc',
            )
            ->values();
    }

    public function sortValue(string $sort): string|int
    {
        return match ($sort) {
            'building' => mb_strtolower($this->buildingName.' '.$this->buildingNickName),
            'address' => mb_strtolower($this->mainAddress === '—' ? '' : $this->mainAddress),
            'rental' => $this->sortRental,
            'tenant' => mb_strtolower($this->occupant),
            'status' => $this->status,
            default => mb_strtolower($this->propertyName),
        };
    }
}
