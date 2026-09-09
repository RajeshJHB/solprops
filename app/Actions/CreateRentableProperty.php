<?php

namespace App\Actions;

use App\Models\Landlord;
use App\Models\Property;
use App\Models\PropertyManager;
use App\Models\Unit;
use App\Support\ActiveRentalScope;
use App\Support\PropertyPlaceholderRental;

class CreateRentableProperty
{
    public function __construct(private PropertyPlaceholderRental $placeholderRental) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __invoke(
        PropertyManager $workspace,
        Property $building,
        Landlord $landlord,
        array $attributes,
        ?ActiveRentalScope $scope = null,
    ): Unit {
        $unit = Unit::query()->create([
            'property_manager_id' => $workspace->id,
            'property_id' => $building->id,
            'landlord_id' => $landlord->id,
            'unit_name' => $attributes['unit_name'] ?? null,
            'main_address' => $building->building_address,
            'unit_address' => $attributes['unit_address'],
            'unit_size' => $attributes['unit_size'] ?? null,
            'bedrooms' => $attributes['bedrooms'] ?? null,
            'bathrooms' => $attributes['bathrooms'] ?? null,
            'lounge' => (bool) ($attributes['lounge'] ?? false),
            'dining' => (bool) ($attributes['dining'] ?? false),
            'kitchen' => (bool) ($attributes['kitchen'] ?? false),
            'open_plan' => (bool) ($attributes['open_plan'] ?? false),
            'parking_covered' => $attributes['parking_covered'] ?? 0,
            'parking_open' => $attributes['parking_open'] ?? 0,
            'description' => $attributes['description'] ?? null,
            'rental_active' => false,
            'month_to_month' => false,
            'lease_deactivated' => false,
            'unit_custom_id' => null,
        ]);

        $this->placeholderRental->createForUnit($unit, $scope);

        return $unit->fresh();
    }
}
