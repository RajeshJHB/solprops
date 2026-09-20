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
use Illuminate\Support\Carbon;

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

test('property details lists lease id tenant and status for each property', function () {
    $user = propertyDetailsManager();
    $portfolio = $user->propertyManager;
    $property = Property::factory()->for($portfolio)->create([
        'building_nick_name' => 'River',
        'building_name' => 'River Cottage',
        'building_address' => '12 River Road',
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
        'main_address' => '12 River Road',
        'unit_custom_id' => '7',
        'lease_start_date' => '2026-01-01',
        'lease_end_date' => '2026-12-31',
        'rental_active' => true,
    ]);
    activateRentalPortfolioFor($user, [$unit]);

    $this->actingAs($user)
        ->get(route('property-details.index'))
        ->assertSuccessful()
        ->assertSee('Properties')
        ->assertSee('River Cottage')
        ->assertSee('(River)')
        ->assertDontSee('href="'.route('properties.show', $property).'"', false)
        ->assertSee('Main address')
        ->assertSee('12 River Road')
        ->assertSee('Lease ID')
        ->assertSee('Lease ID 7')
        ->assertSee('href="'.route('units.edit', $unit).'"', false)
        ->assertDontSee('>View</a>', false)
        ->assertSee('href="'.route('properties.units.show', [$property, $unit]).'"', false)
        ->assertDontSee('>Lease</a>', false)
        ->assertDontSee('>Edit</a>', false)
        ->assertSee('Sam')
        ->assertSee('Active')
        ->assertDontSee('Unit set up');
});

test('property details shows lease id not set when lease is active without a lease id', function () {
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

    expect($unit->rentalIdDisplayLabel())->toBe('Lease ID not set');

    $this->actingAs($user)
        ->get(route('property-details.index'))
        ->assertSuccessful()
        ->assertSee('Cu_Prop')
        ->assertSee('Active')
        ->assertSee('Lease ID not set');
});

test('property details shows every property in one list', function () {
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
        ->assertSee('Add property')
        ->assertSee('Conrad Heights')
        ->assertSee('Coffee Shop')
        ->assertSee('Chop Stix')
        ->assertDontSee('Single unit lease');

    $this->actingAs($user)
        ->get(route('property-details.index'))
        ->assertSuccessful()
        ->assertSee('Coffee Shop')
        ->assertSee('Chop Stix')
        ->assertSee('Conrad Heights')
        ->assertSee('(Heights)')
        ->assertDontSee('View units')
        ->assertDontSee('>View</a>', false)
        ->assertDontSee('>Lease</a>', false)
        ->assertSee('href="'.route('units.edit', $coffeeShop).'"', false)
        ->assertSee('href="'.route('units.edit', $chopStix).'"', false)
        ->assertSee('href="'.route('properties.units.show', [$property, $coffeeShop]).'"', false)
        ->assertSee('href="'.route('properties.units.show', [$property, $chopStix]).'"', false);
});

test('units index redirects to property details', function () {
    $user = propertyDetailsManager();

    $this->actingAs($user)
        ->get(route('units.index'))
        ->assertRedirect(route('property-details.index'));
});

test('lease edit back link exits to the properties list', function () {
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

test('lease id menu lists complete rental records for the portfolio', function () {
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
        ->assertSee('Lease ID')
        ->assertSee('Lease ID 2')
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
        ->assertSee('All Lease IDs')
        ->assertSee('>Lease</a>', false)
        ->assertDontSee('>View</a>', false)
        ->assertDontSee('>Edit</a>', false);
});

test('lease id page defaults to active and can filter inactive and all', function () {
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
        ->assertSee('Lease ID 10')
        ->assertDontSee('Inactive Unit')
        ->assertDontSee('Lease ID 11');

    $this->actingAs($user)
        ->get(route('property-details.rental-ids', ['status' => 'inactive']))
        ->assertSuccessful()
        ->assertSee('Inactive Unit')
        ->assertSee('Lease ID 11')
        ->assertDontSee('Active Unit')
        ->assertDontSee('Lease ID 10');

    $this->actingAs($user)
        ->get(route('property-details.rental-ids', ['status' => 'all']))
        ->assertSuccessful()
        ->assertSee('Active Unit')
        ->assertSee('Inactive Unit')
        ->assertSee('Lease ID 10')
        ->assertSee('Lease ID 11');
});

test('deactivated lease ids remain listed after a unit receives a new lease id', function () {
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
        ->assertSee('Lease ID 1')
        ->assertDontSee('Lease ID 2');

    $this->actingAs($user)
        ->get(route('property-details.rental-ids'))
        ->assertSuccessful()
        ->assertSee('Lease ID 2')
        ->assertDontSee('Lease ID 1');

    $this->actingAs($user)
        ->get(route('property-details.rental-ids', ['status' => 'all']))
        ->assertSuccessful()
        ->assertSee('Lease ID 1')
        ->assertSee('Lease ID 2');
});

test('properties list shows deleted leases while the property still exists', function () {
    Carbon::setTestNow(Carbon::parse('2026-07-15'));

    $user = propertyDetailsManager();
    $portfolio = $user->propertyManager;
    $property = Property::factory()->for($portfolio)->create([
        'building_nick_name' => 'Keep',
        'building_name' => 'Keep House',
        'unit_configuration' => UnitConfiguration::Multiple,
    ]);
    $landlord = Landlord::factory()->for($portfolio)->create();
    $tenant = Tenant::factory()->for($portfolio)->create([
        'name' => 'Dana',
        'surname' => 'Deleted',
        'company_name' => null,
        'company_registration_number' => null,
        'tax_number' => null,
    ]);
    $unit = Unit::factory()->create([
        'property_manager_id' => $portfolio->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'tenant_id' => $tenant->id,
        'unit_name' => 'Shop Keep',
        'unit_custom_id' => '8',
        'lease_start_date' => '2026-01-01',
        'lease_end_date' => '2026-12-31',
        'rental_active' => true,
    ]);
    $lease = $unit->currentLease();
    activateRentalPortfolioFor($user, [$unit]);

    $this->actingAs($user)
        ->post(route('units.deactivate', $unit), [
            'lease_deactivated_on' => '2026-07-15',
            'lease_end_reason' => LeaseEndReason::PrematureCancellation->value,
            'premature_confirmed' => '1',
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($user)
        ->post(route('units.delete-lease', $unit))
        ->assertSessionHasNoErrors();

    $this->actingAs($user)
        ->get(route('property-details.index'))
        ->assertSuccessful()
        ->assertSee('Shop Keep')
        ->assertSee('Keep House')
        ->assertSee('Lease ID 8')
        ->assertSee('Deleted')
        ->assertSee('Dana')
        ->assertSee('href="'.route('property-details.rental-ids.edit', $lease).'"', false)
        ->assertSee('href="'.route('units.edit', $unit).'"', false)
        ->assertDontSee('>Edit</a>', false);

    Carbon::setTestNow();
});

test('properties list hides deleted leases after the property is removed', function () {
    Carbon::setTestNow(Carbon::parse('2026-07-15'));

    $user = propertyDetailsManager();
    $portfolio = $user->propertyManager;
    $property = Property::factory()->for($portfolio)->create([
        'building_nick_name' => 'Gone',
        'building_name' => 'Gone House',
        'unit_configuration' => UnitConfiguration::Multiple,
    ]);
    $landlord = Landlord::factory()->for($portfolio)->create();
    $tenant = Tenant::factory()->for($portfolio)->create();
    $keep = Unit::factory()->create([
        'property_manager_id' => $portfolio->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'tenant_id' => $tenant->id,
        'unit_name' => 'Keep Shop',
        'unit_custom_id' => '9',
        'lease_start_date' => '2026-01-01',
        'lease_end_date' => '2026-12-31',
        'rental_active' => true,
    ]);
    $remove = Unit::factory()->create([
        'property_manager_id' => $portfolio->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'tenant_id' => $tenant->id,
        'unit_name' => 'Remove Shop',
        'unit_custom_id' => '12',
        'lease_start_date' => '2026-01-01',
        'lease_end_date' => '2026-12-31',
        'rental_active' => true,
    ]);
    activateRentalPortfolioFor($user, [$keep, $remove]);

    $this->actingAs($user)
        ->delete(route('units.destroy', $remove))
        ->assertRedirect(route('property-details.index'));

    $this->actingAs($user)
        ->get(route('property-details.index'))
        ->assertSuccessful()
        ->assertSee('Keep Shop')
        ->assertSee('Lease ID 9')
        ->assertDontSee('Remove Shop')
        ->assertDontSee('Lease ID 12');

    Carbon::setTestNow();
});
