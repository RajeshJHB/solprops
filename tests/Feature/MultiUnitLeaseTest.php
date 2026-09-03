<?php

use App\Enums\AppRole;
use App\Enums\LeaseEndReason;
use App\Enums\LicenceTier;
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

/**
 * @return array{0: User, 1: PropertyManager, 2: Property, 3: Landlord, 4: Tenant}
 */
function multiUnitManager(): array
{
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    $portfolio = PropertyManager::factory()->for($user)->create();
    $portfolio->applyLicence(LicenceTier::Five);
    $property = Property::factory()->for($portfolio)->create([
        'unit_configuration' => UnitConfiguration::Multiple,
    ]);
    $landlord = Landlord::factory()->for($portfolio)->create();
    $tenant = Tenant::factory()->for($portfolio)->create();

    return [$user->fresh(['propertyManager', 'roles']), $portfolio->fresh(), $property, $landlord, $tenant];
}

test('multiple unit property details lists unit name rental id and lease status', function () {
    [$user, $portfolio, $property, $landlord, $tenant] = multiUnitManager();

    $unit = Unit::factory()->create([
        'property_manager_id' => $portfolio->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'tenant_id' => $tenant->id,
        'unit_name' => 'Shop A',
        'unit_address' => 'Ground floor',
        'unit_custom_id' => '1',
        'month_to_month' => true,
        'month_to_month_start_date' => '2026-07-01',
        'rental_active' => true,
    ]);
    activateRentalPortfolioFor($user, [$unit]);

    $this->actingAs($user)
        ->get(route('property-details.show', $property))
        ->assertSuccessful()
        ->assertSee('Unit name')
        ->assertSee('Rental ID')
        ->assertSee('Shop A')
        ->assertSee('Rental ID 1')
        ->assertSee('Active')
        ->assertSee('Lease');
});

test('multiple units on one property get sequential rental ids', function () {
    [$user, $portfolio, $property, $landlord, $tenant] = multiUnitManager();
    $tenantB = Tenant::factory()->for($portfolio)->create();

    $unitA = Unit::factory()->create([
        'property_manager_id' => $portfolio->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'tenant_id' => $tenant->id,
        'unit_name' => 'Unit A',
        'unit_address' => 'A1',
        'unit_custom_id' => null,
        'rental_active' => false,
    ]);

    $unitB = Unit::factory()->create([
        'property_manager_id' => $portfolio->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'tenant_id' => $tenantB->id,
        'unit_name' => 'Unit B',
        'unit_address' => 'B1',
        'unit_custom_id' => null,
        'rental_active' => false,
    ]);
    activateUnitLeaseAccess($user, $unitA, $landlord);

    $this->actingAs($user)
        ->put(route('units.update', $unitA), [
            'property_id' => $property->id,
            'landlord_id' => $landlord->id,
            'tenant_id' => $tenant->id,
            'month_to_month' => '1',
            'month_to_month_start_date' => '2026-07-01',
        ])
        ->assertRedirect(route('property-details.show', $property))
        ->assertSessionHasNoErrors();

    $this->actingAs($user)
        ->put(route('units.update', $unitB), [
            'property_id' => $property->id,
            'landlord_id' => $landlord->id,
            'tenant_id' => $tenantB->id,
            'month_to_month' => '1',
            'month_to_month_start_date' => '2026-07-01',
        ])
        ->assertRedirect(route('property-details.show', $property))
        ->assertSessionHasNoErrors();

    expect($unitA->fresh()->unit_custom_id)->toBe('1')
        ->and($unitA->fresh()->rental_active)->toBeTrue()
        ->and($unitB->fresh()->unit_custom_id)->toBe('2')
        ->and($unitB->fresh()->rental_active)->toBeTrue();

    $this->actingAs($user)
        ->post(route('units.deactivate', $unitA), [
            'lease_deactivated_on' => '2026-07-31',
            'lease_end_reason' => LeaseEndReason::MonthToMonthEnded->value,
        ])
        ->assertRedirect(route('property-details.show', $property));

    expect($unitA->fresh()->unit_custom_id)->toBe('1')
        ->and($unitA->fresh()->lease_deactivated)->toBeTrue()
        ->and($unitA->fresh()->currentLeaseStatus())->toBe('inactive');

    $this->actingAs($user)
        ->put(route('units.update', $unitA), [
            'property_id' => $property->id,
            'landlord_id' => $landlord->id,
            'tenant_id' => $tenant->id,
            'renewing' => '1',
            'month_to_month' => '1',
            'month_to_month_start_date' => '2026-07-01',
        ])
        ->assertRedirect(route('property-details.show', $property));

    expect($unitA->fresh()->unit_custom_id)->toBe('3')
        ->and($unitA->fresh()->rentalIdLabel())->toBe('Rental ID 3');
});

test('legacy non numeric rental ids are replaced with sequential numbers for active leases', function () {
    [$user, $portfolio, $property, $landlord, $tenant] = multiUnitManager();

    $unit = Unit::factory()->create([
        'property_manager_id' => $portfolio->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'tenant_id' => $tenant->id,
        'unit_name' => 'Coffee Shop',
        'unit_address' => 'CCSHOP_A',
        'unit_custom_id' => 'CONRADHEIGHTSRANDBURG-RS01-CCSHOPA-WEST',
        'month_to_month' => false,
        'rental_active' => false,
    ]);
    activateRentalPortfolioFor($user, [$unit]);
    $portfolio->update(['rental_id_sequence' => 0]);

    $this->actingAs($user)
        ->put(route('units.update', $unit), [
            'property_id' => $property->id,
            'landlord_id' => $landlord->id,
            'tenant_id' => $tenant->id,
            'month_to_month' => '1',
            'month_to_month_start_date' => '2026-07-01',
        ])
        ->assertRedirect(route('property-details.show', $property))
        ->assertSessionHasNoErrors();

    expect($unit->fresh()->unit_custom_id)->toBe('1')
        ->and($unit->fresh()->rentalIdLabel())->toBe('Rental ID 1');
});

test('sequential rental ids skip numbers already used in the portfolio', function () {
    [$user, $portfolio, $property, $landlord, $tenant] = multiUnitManager();

    $taken = Unit::factory()->create([
        'property_manager_id' => $portfolio->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'unit_custom_id' => '1',
        'rental_active' => true,
        'month_to_month' => true,
        'month_to_month_start_date' => '2026-07-01',
        'unit_address' => 'Taken',
        'tenant_id' => $tenant->id,
    ]);
    $portfolio->update(['rental_id_sequence' => 0]);

    $unit = Unit::factory()->create([
        'property_manager_id' => $portfolio->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'tenant_id' => $tenant->id,
        'unit_name' => 'Next unit',
        'unit_address' => 'Free',
        'unit_custom_id' => null,
        'rental_active' => false,
    ]);
    activateRentalPortfolioFor($user, [$taken]);

    $this->actingAs($user)
        ->put(route('units.update', $unit), [
            'property_id' => $property->id,
            'landlord_id' => $landlord->id,
            'tenant_id' => $tenant->id,
            'month_to_month' => '1',
            'month_to_month_start_date' => '2026-07-01',
        ])
        ->assertRedirect(route('property-details.show', $property))
        ->assertSessionHasNoErrors();

    expect($unit->fresh()->unit_custom_id)->toBe('2');
});

test('multi unit property show lists each unit separately with its own edit link', function () {
    [$user, $portfolio, $property, $landlord, $tenant] = multiUnitManager();

    $unitA = Unit::factory()->create([
        'property_manager_id' => $portfolio->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'tenant_id' => $tenant->id,
        'unit_name' => 'Coffee Shop',
        'unit_address' => 'Ground floor',
        'unit_custom_id' => '40',
    ]);
    $unitB = Unit::factory()->create([
        'property_manager_id' => $portfolio->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'tenant_id' => null,
        'unit_name' => 'Chop Stix',
        'unit_address' => 'First floor',
        'unit_custom_id' => '41',
    ]);
    activateRentalPortfolioFor($user, [$unitA, $unitB]);

    $this->actingAs($user)
        ->get(route('properties.show', $property))
        ->assertSuccessful()
        ->assertSee('Coffee Shop')
        ->assertSee('Chop Stix')
        ->assertSee('Add unit')
        ->assertSee(route('properties.units.create', $property), false)
        ->assertSee(route('properties.units.edit', [$property, $unitA]), false)
        ->assertSee(route('properties.units.edit', [$property, $unitB]), false)
        ->assertSee('Edit unit')
        ->assertDontSee('>Lease</a>', false)
        ->assertDontSee(route('units.edit', $unitA), false);
});

test('each unit on a multi unit property can be edited individually', function () {
    [$user, $portfolio, $property, $landlord, $tenant] = multiUnitManager();

    $unitA = Unit::factory()->create([
        'property_manager_id' => $portfolio->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'tenant_id' => $tenant->id,
        'unit_name' => 'Old A',
        'unit_address' => 'Old address A',
        'unit_custom_id' => '50',
    ]);
    $unitB = Unit::factory()->create([
        'property_manager_id' => $portfolio->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'tenant_id' => null,
        'unit_name' => 'Old B',
        'unit_address' => 'Old address B',
        'unit_custom_id' => '51',
    ]);
    activateRentalPortfolioFor($user, [$unitA, $unitB]);

    $this->actingAs($user)
        ->get(route('properties.units.edit', [$property, $unitA]))
        ->assertSuccessful()
        ->assertSee('Edit unit')
        ->assertSee('Unit name')
        ->assertSee('Unit address cannot be changed after the unit is created.')
        ->assertDontSee('name="unit_address"', false);

    $this->actingAs($user)
        ->put(route('properties.units.update', [$property, $unitA]), [
            'unit_name' => 'Shop Front',
            'unit_address' => '12 High St',
            'unit_size' => '50m2',
            'bedrooms' => 0,
            'bathrooms' => 1,
            'lounge' => '0',
            'kitchen' => '1',
            'parking_covered' => 0,
            'parking_open' => 1,
            'description' => 'Retail',
        ])
        ->assertRedirect(route('properties.show', $property))
        ->assertSessionHasNoErrors();

    expect($unitA->fresh()->unit_name)->toBe('Shop Front')
        ->and($unitA->fresh()->unit_address)->toBe('Old address A')
        ->and($unitB->fresh()->unit_name)->toBe('Old B');
});

test('adding a unit from a property captures physical details without a lease', function () {
    [$user, $portfolio, $property, $landlord] = multiUnitManager();

    $existing = Unit::factory()->create([
        'property_manager_id' => $portfolio->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'unit_name' => 'Existing',
        'unit_address' => 'Taken address',
    ]);
    activateUnitLeaseAccess($user, $existing, $landlord);

    $this->actingAs($user)
        ->get(route('properties.units.create', $property))
        ->assertSuccessful()
        ->assertSee('Add unit')
        ->assertSee('Physical unit details only')
        ->assertSee('Unit address')
        ->assertDontSee('Month to month')
        ->assertDontSee('Lease start');

    $this->actingAs($user)
        ->post(route('properties.units.store', $property), [
            'unit_name' => 'New Shop',
            'unit_address' => 'Unique address 22',
            'unit_size' => '40m2',
            'bedrooms' => 0,
            'bathrooms' => 1,
            'kitchen' => '1',
            'parking_covered' => 0,
            'parking_open' => 1,
            'description' => 'Fresh unit',
        ])
        ->assertRedirect(route('properties.show', $property))
        ->assertSessionHasNoErrors();

    $unit = $property->units()->where('unit_address', 'Unique address 22')->first();

    expect($unit)->not->toBeNull()
        ->and($unit->unit_name)->toBe('New Shop')
        ->and($unit->landlord_id)->toBe($landlord->id)
        ->and($unit->tenant_id)->toBeNull()
        ->and($unit->rental_active)->toBeFalse()
        ->and($unit->lease_start_date)->toBeNull();
});

test('unit address must be unique within the property', function () {
    [$user, $portfolio, $property, $landlord] = multiUnitManager();

    $existing = Unit::factory()->create([
        'property_manager_id' => $portfolio->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'unit_address' => 'Shop A',
    ]);
    activateUnitLeaseAccess($user, $existing, $landlord);

    $this->actingAs($user)
        ->from(route('properties.units.create', $property))
        ->post(route('properties.units.store', $property), [
            'unit_name' => 'Duplicate',
            'unit_address' => 'Shop A',
        ])
        ->assertRedirect(route('properties.units.create', $property))
        ->assertSessionHasErrors('unit_address');
});

test('unit address uniqueness can be checked live while adding a unit', function () {
    [$user, $portfolio, $property, $landlord] = multiUnitManager();

    $existing = Unit::factory()->create([
        'property_manager_id' => $portfolio->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'unit_address' => 'Shop A',
    ]);
    activateUnitLeaseAccess($user, $existing, $landlord);

    $this->actingAs($user)
        ->get(route('properties.units.create', $property))
        ->assertSuccessful()
        ->assertSee(route('properties.units.check-address', $property), false)
        ->assertSee('data-check-address-url', false);

    $this->actingAs($user)
        ->getJson(route('properties.units.check-address', [
            'property' => $property,
            'unit_address' => 'Shop A',
        ]))
        ->assertSuccessful()
        ->assertJson([
            'available' => false,
            'message' => 'This address is already used on this property.',
        ]);

    $this->actingAs($user)
        ->getJson(route('properties.units.check-address', [
            'property' => $property,
            'unit_address' => 'Shop B',
        ]))
        ->assertSuccessful()
        ->assertJson([
            'available' => true,
            'message' => 'Address is available.',
        ]);
});
