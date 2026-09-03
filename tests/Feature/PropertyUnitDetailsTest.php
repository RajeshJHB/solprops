<?php

use App\Enums\AppRole;
use App\Enums\UnitConfiguration;
use App\Models\Landlord;
use App\Models\Property;
use App\Models\PropertyManager;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    foreach (AppRole::cases() as $role) {
        Role::query()->firstOrCreate(
            ['number' => $role->value],
            ['name' => $role->label()]
        );
    }
});

test('property edit page shows unit physical fields and saves them', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    $portfolio = PropertyManager::factory()->for($user)->create();
    $property = Property::factory()->for($portfolio)->create([
        'unit_configuration' => UnitConfiguration::Single,
        'building_name' => 'River House',
        'building_nick_name' => 'RIVER',
    ]);
    $landlord = Landlord::factory()->for($portfolio)->create();
    $tenant = Tenant::factory()->for($portfolio)->create();
    $unit = Unit::factory()->create([
        'property_manager_id' => $portfolio->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'tenant_id' => $tenant->id,
        'unit_address' => 'Old address',
        'unit_size' => '40m2',
        'bedrooms' => 1,
        'bathrooms' => 1,
        'lounge' => true,
        'dining' => false,
        'kitchen' => true,
        'open_plan' => false,
        'parking_covered' => 0,
        'parking_open' => 1,
        'description' => 'Old description',
        'unit_custom_id' => '60',
    ]);
    $user = $user->fresh(['propertyManager', 'roles']);
    activateRentalPortfolioFor($user, [$unit]);

    $this->actingAs($user)
        ->get(route('properties.edit', $property))
        ->assertSuccessful()
        ->assertSee('Details')
        ->assertSee('Unit name')
        ->assertSee('Unit address')
        ->assertSee('Unit address cannot be changed after the unit is created.')
        ->assertDontSee('Month to month');

    $this->actingAs($user)
        ->put(route('properties.update', $property), [
            'building_name' => 'River House',
            'building_nick_name' => 'RIVER',
            'building_address' => '1 River Rd',
            'unit_configuration' => UnitConfiguration::Single->value,
            'note' => null,
            'units' => [
                $unit->id => [
                    'unit_name' => 'Corner flat',
                    'unit_address' => 'Flat 2',
                    'unit_size' => '65m2',
                    'bedrooms' => 2,
                    'bathrooms' => 2,
                    'lounge' => '1',
                    'dining' => '1',
                    'kitchen' => '1',
                    'open_plan' => '1',
                    'parking_covered' => 1,
                    'parking_open' => 0,
                    'description' => 'Corner unit with balcony',
                ],
            ],
        ])
        ->assertRedirect(route('properties.show', $property))
        ->assertSessionHasNoErrors();

    $unit->refresh();

    expect($unit->unit_name)->toBe('Corner flat')
        ->and($unit->unit_address)->toBe('Old address')
        ->and($unit->unit_size)->toBe('65m2')
        ->and($unit->bedrooms)->toBe(2)
        ->and($unit->bathrooms)->toBe(2)
        ->and($unit->lounge)->toBeTrue()
        ->and($unit->dining)->toBeTrue()
        ->and($unit->kitchen)->toBeTrue()
        ->and($unit->open_plan)->toBeTrue()
        ->and($unit->parking_covered)->toBe(1)
        ->and($unit->parking_open)->toBe(0)
        ->and($unit->description)->toBe('Corner unit with balcony');

    $this->actingAs($user)
        ->get(route('properties.show', $property))
        ->assertSuccessful()
        ->assertSee('Corner flat')
        ->assertSee('Old address')
        ->assertSee('65m2')
        ->assertSee('Corner unit with balcony')
        ->assertSee('Details')
        ->assertSee('Edit Details')
        ->assertDontSee('>Units</h2>', false)
        ->assertDontSee('Edit unit');
});

test('unit lease update does not clear physical details set on the property page', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    $portfolio = PropertyManager::factory()->for($user)->create();
    $property = Property::factory()->for($portfolio)->create([
        'unit_configuration' => UnitConfiguration::Single,
    ]);
    $landlord = Landlord::factory()->for($portfolio)->create();
    $tenant = Tenant::factory()->for($portfolio)->create();
    $unit = Unit::factory()->create([
        'property_manager_id' => $portfolio->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'tenant_id' => $tenant->id,
        'unit_address' => 'Keep me',
        'unit_size' => '80m2',
        'bedrooms' => 3,
        'bathrooms' => 2,
        'lounge' => true,
        'kitchen' => true,
        'parking_covered' => 2,
        'description' => 'Keep description',
        'unit_custom_id' => null,
    ]);
    $user = $user->fresh(['propertyManager', 'roles']);
    activateUnitLeaseAccess($user, $unit, $landlord);

    $this->actingAs($user)
        ->put(route('units.update', $unit), [
            'property_id' => $property->id,
            'landlord_id' => $landlord->id,
            'tenant_id' => $tenant->id,
            'month_to_month' => '1',
            'month_to_month_start_date' => '2026-07-01',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $unit->refresh();

    expect($unit->rental_active)->toBeTrue()
        ->and($unit->unit_address)->toBe('Keep me')
        ->and($unit->unit_size)->toBe('80m2')
        ->and($unit->bedrooms)->toBe(3)
        ->and($unit->description)->toBe('Keep description');
});
