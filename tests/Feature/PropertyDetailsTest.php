<?php

use App\Enums\AppRole;
use App\Enums\LeaseEndReason;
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

function propertyDetailsManager(): User
{
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    PropertyManager::factory()->for($user)->create();

    return $user->fresh(['propertyManager', 'roles']);
}

test('single unit property details returns not found when property has no portfolio leases', function () {
    $user = propertyDetailsManager();
    $property = Property::factory()->for($user->propertyManager)->create([
        'unit_configuration' => UnitConfiguration::Single,
    ]);

    $this->actingAs($user)
        ->get(route('property-details.show', $property))
        ->assertNotFound();
});

test('buildings page shows rental id tenant and status for single unit properties', function () {
    $user = propertyDetailsManager();
    $portfolio = $user->propertyManager;
    $property = Property::factory()->for($portfolio)->create([
        'building_nick_name' => 'River',
        'building_name' => 'River Cottage',
        'unit_configuration' => UnitConfiguration::Single,
    ]);
    $landlord = Landlord::factory()->for($portfolio)->create();
    $tenant = Tenant::factory()->for($portfolio)->create([
        'name' => 'Sam',
        'surname' => 'Single',
        'company_name' => null,
        'company_registration_number' => null,
        'tax_number' => null,
    ]);

    $unit = Unit::factory()->create([
        'property_manager_id' => $portfolio->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'tenant_id' => $tenant->id,
        'unit_custom_id' => '7',
        'lease_start_date' => '2026-01-01',
        'lease_end_date' => '2026-12-31',
        'rental_active' => true,
    ]);
    activateRentalPortfolioFor($user, [$unit]);

    $this->actingAs($user)
        ->get(route('property-details.index'))
        ->assertSuccessful()
        ->assertSee('Single-unit properties')
        ->assertSee('River')
        ->assertSee('River Cottage')
        ->assertSee('Rental ID')
        ->assertSee('Rental ID 7')
        ->assertSee('Sam')
        ->assertSee('Active')
        ->assertDontSee('Unit set up');
});

test('property details shows rental id not set when lease is active without a rental id', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::RoleManager->value)->first());
    PropertyManager::factory()->for($user)->create();
    $user = $user->fresh(['propertyManager', 'roles']);

    $property = Property::factory()->for($user->propertyManager)->create([
        'building_nick_name' => 'Cu_Prop',
        'building_name' => 'Custom Property',
        'unit_configuration' => UnitConfiguration::Single,
    ]);

    $unit = Unit::factory()->create([
        'property_manager_id' => $user->propertyManager->id,
        'property_id' => $property->id,
        'unit_custom_id' => null,
        'lease_start_date' => '2026-01-01',
        'lease_end_date' => '2026-12-31',
        'rental_active' => true,
    ]);

    expect($unit->rentalIdDisplayLabel())->toBe('Rental ID not set');

    $this->actingAs($user)
        ->get(route('property-details.index'))
        ->assertSuccessful()
        ->assertSee('Cu_Prop')
        ->assertSee('Active')
        ->assertSee('Rental ID not set');
});

test('multiple unit property details shows the units list page', function () {
    $user = propertyDetailsManager();
    $property = Property::factory()->for($user->propertyManager)->create([
        'building_nick_name' => 'Heights',
        'building_name' => 'Conrad Heights',
        'unit_configuration' => UnitConfiguration::Multiple,
    ]);
    $landlord = Landlord::factory()->for($user->propertyManager)->create();
    $coffeeShop = Unit::factory()->create([
        'property_manager_id' => $user->propertyManager->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'unit_name' => 'Coffee Shop',
        'unit_address' => 'Ground floor',
        'unit_custom_id' => '20',
    ]);
    $chopStix = Unit::factory()->create([
        'property_manager_id' => $user->propertyManager->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'unit_name' => 'Chop Stix',
        'unit_address' => 'First floor',
        'unit_custom_id' => '21',
    ]);
    activateRentalPortfolioFor($user, [$coffeeShop, $chopStix]);

    $this->actingAs($user)
        ->get(route('property-details.show', $property))
        ->assertSuccessful()
        ->assertSee('Add unit')
        ->assertSee('Conrad Heights')
        ->assertSee('Coffee Shop')
        ->assertSee('Chop Stix')
        ->assertDontSee('Single unit lease');

    $this->actingAs($user)
        ->get(route('property-details.index'))
        ->assertSuccessful()
        ->assertSee('Multiple-unit properties')
        ->assertSee('Coffee Shop')
        ->assertSee('Chop Stix')
        ->assertDontSee('View units')
        ->assertSee('Details')
        ->assertSee('href="'.route('units.edit', $coffeeShop).'"', false)
        ->assertSee('href="'.route('units.edit', $chopStix).'"', false)
        ->assertDontSee('href="'.route('units.show', $coffeeShop).'"', false)
        ->assertDontSee('>View</a>', false)
        ->assertDontSee('>Lease</a>', false);
});

test('units index redirects to property details', function () {
    $user = propertyDetailsManager();

    $this->actingAs($user)
        ->get(route('units.index'))
        ->assertRedirect(route('property-details.index'));
});

test('single unit lease edit back link exits to property details index', function () {
    $user = propertyDetailsManager();
    $property = Property::factory()->for($user->propertyManager)->create([
        'unit_configuration' => UnitConfiguration::Single,
    ]);
    $landlord = Landlord::factory()->for($user->propertyManager)->create();
    $unit = Unit::factory()->create([
        'property_manager_id' => $user->propertyManager->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'unit_address' => 'A1',
        'unit_custom_id' => '30',
    ]);
    activateRentalPortfolioFor($user, [$unit]);

    $this->actingAs($user)
        ->get(route('units.edit', $unit))
        ->assertSuccessful()
        ->assertSee('href="'.route('property-details.index').'"', false)
        ->assertDontSee('href="'.route('property-details.show', $property).'"', false);
});

test('rental id menu lists complete rental records for the portfolio', function () {
    $user = propertyDetailsManager();
    $portfolio = $user->propertyManager;
    $property = Property::factory()->for($portfolio)->create([
        'building_nick_name' => 'Oak',
        'building_name' => 'Oak House',
        'unit_configuration' => UnitConfiguration::Multiple,
    ]);
    $landlord = Landlord::factory()->for($portfolio)->create([
        'first_name' => 'Lara',
        'surname' => 'Lord',
    ]);
    $tenant = Tenant::factory()->for($portfolio)->create([
        'name' => 'Tina',
        'surname' => 'Tenant',
        'company_name' => null,
        'company_registration_number' => null,
        'tax_number' => null,
    ]);

    $unit = Unit::factory()->create([
        'property_manager_id' => $portfolio->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'tenant_id' => $tenant->id,
        'unit_name' => 'Shop A',
        'unit_address' => 'Ground floor',
        'unit_custom_id' => '2',
        'lease_start_date' => '2026-01-01',
        'lease_end_date' => '2026-12-31',
        'month_to_month' => true,
        'month_to_month_start_date' => '2026-07-01',
        'rental_active' => true,
    ]);
    activateRentalPortfolioFor($user, [$unit]);

    $this->actingAs($user)
        ->get(route('property-details.rental-ids'))
        ->assertSuccessful()
        ->assertSee('Rental ID')
        ->assertSee('Rental ID 2')
        ->assertSee('Oak')
        ->assertSee('Shop A')
        ->assertSee('Ground floor')
        ->assertSee('Lara')
        ->assertSee('Tina')
        ->assertSee('2026-01-01')
        ->assertSee('2026-12-31')
        ->assertSee('2026-07-01')
        ->assertSee('Y')
        ->assertSee('Active')
        ->assertSee('option value="active"', false)
        ->assertSee('option value="inactive"', false)
        ->assertSee('All Rental IDs');
});

test('rental id page defaults to active and can filter inactive and all', function () {
    $user = propertyDetailsManager();
    $portfolio = $user->propertyManager;
    $property = Property::factory()->for($portfolio)->create([
        'unit_configuration' => UnitConfiguration::Multiple,
    ]);
    $landlord = Landlord::factory()->for($portfolio)->create();

    $activeUnit = Unit::factory()->create([
        'property_manager_id' => $portfolio->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'unit_name' => 'Active Unit',
        'unit_custom_id' => '10',
        'lease_start_date' => '2026-01-01',
        'lease_end_date' => '2026-12-31',
        'month_to_month' => false,
        'rental_active' => true,
    ]);

    $inactiveUnit = Unit::factory()->create([
        'property_manager_id' => $portfolio->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'unit_name' => 'Inactive Unit',
        'unit_custom_id' => '11',
        'lease_start_date' => '2026-01-01',
        'lease_end_date' => '2026-06-30',
        'month_to_month' => false,
        'lease_deactivated' => true,
        'lease_deactivated_on' => '2026-06-30',
        'rental_active' => false,
    ]);
    activateRentalPortfolioFor($user, [$activeUnit, $inactiveUnit]);

    $this->actingAs($user)
        ->get(route('property-details.rental-ids'))
        ->assertSuccessful()
        ->assertSee('Active Unit')
        ->assertSee('Rental ID 10')
        ->assertDontSee('Inactive Unit')
        ->assertDontSee('Rental ID 11');

    $this->actingAs($user)
        ->get(route('property-details.rental-ids', ['status' => 'inactive']))
        ->assertSuccessful()
        ->assertSee('Inactive Unit')
        ->assertSee('Rental ID 11')
        ->assertDontSee('Active Unit')
        ->assertDontSee('Rental ID 10');

    $this->actingAs($user)
        ->get(route('property-details.rental-ids', ['status' => 'all']))
        ->assertSuccessful()
        ->assertSee('Active Unit')
        ->assertSee('Inactive Unit')
        ->assertSee('Rental ID 10')
        ->assertSee('Rental ID 11');
});

test('deactivated rental ids remain listed after a unit receives a new rental id', function () {
    $user = propertyDetailsManager();
    $portfolio = $user->propertyManager;
    $property = Property::factory()->for($portfolio)->create([
        'unit_configuration' => UnitConfiguration::Multiple,
    ]);
    $landlord = Landlord::factory()->for($portfolio)->create();
    $tenant = Tenant::factory()->for($portfolio)->create();

    $unit = Unit::factory()->create([
        'property_manager_id' => $portfolio->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'tenant_id' => $tenant->id,
        'unit_name' => 'Shop Front',
        'unit_custom_id' => '1',
        'lease_start_date' => '2026-01-01',
        'lease_end_date' => '2026-12-31',
        'month_to_month' => true,
        'month_to_month_start_date' => '2026-07-01',
        'rental_active' => true,
    ]);
    $portfolio->update(['rental_id_sequence' => 1]);
    activateRentalPortfolioFor($user, [$unit]);

    $this->actingAs($user)
        ->post(route('units.deactivate', $unit), [
            'lease_deactivated_on' => '2026-07-10',
            'lease_end_reason' => LeaseEndReason::MonthToMonthEnded->value,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->actingAs($user)
        ->put(route('units.update', $unit), [
            'property_id' => $property->id,
            'landlord_id' => $landlord->id,
            'tenant_id' => $tenant->id,
            'renewing' => '1',
            'month_to_month' => '1',
            'month_to_month_start_date' => '2026-08-01',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($unit->fresh()->unit_custom_id)->toBe('2');

    $this->actingAs($user)
        ->get(route('property-details.rental-ids', ['status' => 'inactive']))
        ->assertSuccessful()
        ->assertSee('Rental ID 1')
        ->assertDontSee('Rental ID 2');

    $this->actingAs($user)
        ->get(route('property-details.rental-ids'))
        ->assertSuccessful()
        ->assertSee('Rental ID 2')
        ->assertDontSee('Rental ID 1');

    $this->actingAs($user)
        ->get(route('property-details.rental-ids', ['status' => 'all']))
        ->assertSuccessful()
        ->assertSee('Rental ID 1')
        ->assertSee('Rental ID 2');
});
