<?php

use App\Enums\AppRole;
use App\Enums\LicenceTier;
use App\Enums\UnitConfiguration;
use App\Models\Bank;
use App\Models\Landlord;
use App\Models\Property;
use App\Models\PropertyManager;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\UnitLease;
use App\Models\User;
use App\Support\PropertyPlaceholderRental;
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

function actingAsPropertyManager(): User
{
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    PropertyManager::factory()->for($user)->create();

    $user = $user->fresh(['propertyManager', 'roles']);
    activateRentalPortfolioFor($user);

    return $user->fresh(['propertyManager', 'roles', 'activeRentalPortfolio']);
}

test('property managers can create banks with branch swift and note', function () {
    $user = actingAsPropertyManager();

    $this->actingAs($user)
        ->post(route('banks.store'), [
            'name' => 'First National',
            'branch_code' => '250655',
            'swift_code' => 'FIRNZAJJ',
            'note' => 'Main clearing bank',
        ])
        ->assertRedirect(route('banks.index'));

    $bank = Bank::query()->first();

    expect($bank)->not->toBeNull()
        ->and($bank->name)->toBe('First National')
        ->and($bank->branch_code)->toBe('250655')
        ->and($bank->swift_code)->toBe('FIRNZAJJ')
        ->and($bank->note)->toBe('Main clearing bank')
        ->and($bank->property_manager_id)->toBe($user->propertyManager->id);
});

test('property create is allowed when active rental licence slots are full', function () {
    $user = actingAsPropertyManager();
    $portfolio = $user->propertyManager;
    $portfolio->applyLicence(LicenceTier::One);

    Property::factory()->for($portfolio)->create();

    $this->actingAs($user)
        ->post(route('properties.store'), [
            'building_name' => 'Second Building',
            'building_nick_name' => 'SEC-2',
            'building_address' => '1 Test Road',
            'note' => null,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(Property::query()->count())->toBe(2);
});

test('a building cannot be saved without an address', function () {
    $user = actingAsPropertyManager();

    $this->actingAs($user)
        ->get(route('properties.create'))
        ->assertSuccessful()
        ->assertSee('Address *')
        ->assertSee('data-building-name-nick', false);

    $this->actingAs($user)
        ->from(route('properties.create'))
        ->post(route('properties.store'), [
            'building_name' => 'No Address House',
            'building_nick_name' => 'NAH-1',
            'building_address' => '   ',
            'note' => null,
        ])
        ->assertRedirect(route('properties.create'))
        ->assertSessionHasErrors('building_address');

    expect(Property::query()->where('building_nick_name', 'NAH-1')->exists())->toBeFalse();
});

test('creating a building does not create a lease id', function () {
    $user = actingAsPropertyManager();

    $response = $this->actingAs($user)
        ->post(route('properties.store'), [
            'building_name' => 'Harbour View',
            'building_nick_name' => 'HAR-1',
            'building_address' => '9 Quay Street',
            'note' => null,
        ]);

    $property = Property::query()->where('building_nick_name', 'HAR-1')->first();

    expect($property)->not->toBeNull();

    $response->assertRedirect(route('properties.show', $property));

    expect(UnitLease::query()->where('property_id', $property->id)->exists())->toBeFalse()
        ->and($property->units()->exists())->toBeFalse()
        ->and($property->rental_portfolio_id)->toBe($user->active_rental_portfolio_id);

    $this->actingAs($user->fresh(['roles', 'activeRentalPortfolio']))
        ->get(route('properties.index'))
        ->assertSuccessful()
        ->assertSee('Building name')
        ->assertSee('Main address')
        ->assertSee('Date created')
        ->assertSee('Properties')
        ->assertDontSee('Nick name')
        ->assertDontSee('>Open</a>', false)
        ->assertSee('Harbour View')
        ->assertSee('9 Quay Street')
        ->assertSee('(HAR-1)')
        ->assertSee('href="'.route('properties.show', $property).'"', false)
        ->assertSee($property->created_at->format('Y-m-d'));
});

test('role manager building create does not add a lease id', function () {
    $roleManager = User::factory()->create();
    $roleManager->roles()->attach(Role::query()->where('number', AppRole::RoleManager->value)->first());
    PropertyManager::factory()->for($roleManager)->create();

    $roleManager = $roleManager->fresh(['roles', 'propertyManager']);

    expect($roleManager->active_rental_portfolio_id)->toBeNull();

    $this->actingAs($roleManager)
        ->post(route('properties.store'), [
            'building_name' => 'Role Manager Tower',
            'building_nick_name' => 'RMT-1',
            'building_address' => '100 Admin Way',
            'note' => null,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $property = Property::query()->where('building_nick_name', 'RMT-1')->firstOrFail();

    expect(UnitLease::query()->where('property_id', $property->id)->exists())->toBeFalse();

    $this->actingAs($roleManager)
        ->get(route('rental-portfolios.index'))
        ->assertSuccessful()
        ->assertDontSee('RMT-1');
});

test('creating a building does not create a shell unit', function () {
    $user = actingAsPropertyManager();

    $this->actingAs($user)
        ->post(route('properties.store'), [
            'building_name' => 'Cottage',
            'building_nick_name' => 'COT-1',
            'building_address' => '1 Lane',
            'note' => null,
        ])
        ->assertRedirect();

    $property = Property::query()->where('building_nick_name', 'COT-1')->firstOrFail();

    expect($property->units()->exists())->toBeFalse()
        ->and(UnitLease::query()->where('property_id', $property->id)->exists())->toBeFalse();
});

test('placeholder backfill reuses an existing single unit instead of creating another', function () {
    $user = actingAsPropertyManager();
    $workspace = $user->propertyManager;
    $property = Property::factory()->for($workspace)->create([
        'unit_configuration' => UnitConfiguration::Single,
        'building_nick_name' => 'SOLO',
        'building_name' => 'Solo Cottage',
    ]);
    $landlord = Landlord::factory()->for($workspace)->create();
    $unit = Unit::factory()->create([
        'property_manager_id' => $workspace->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'unit_name' => 'Main',
        'unit_address' => '1 Main Rd',
        'unit_custom_id' => null,
    ]);

    expect(UnitLease::query()->where('property_id', $property->id)->exists())->toBeFalse();

    $lease = app(PropertyPlaceholderRental::class)->createForUnit($unit);

    expect($property->units()->count())->toBe(1)
        ->and($unit->fresh()->unit_custom_id)->toBe($lease->rental_id)
        ->and($unit->fresh()->unit_name)->toBe('Main')
        ->and($lease->unit_id)->toBe($unit->id)
        ->and($lease->landlord_id)->toBe($landlord->id);
});

test('placeholder extra unit on a single unit property is merged into the real unit', function () {
    $user = actingAsPropertyManager();
    $workspace = $user->propertyManager;
    $property = Property::factory()->for($workspace)->create([
        'unit_configuration' => UnitConfiguration::Single,
        'building_nick_name' => 'Cu_Prop',
        'building_name' => 'Cursor Prop',
    ]);
    $landlord = Landlord::factory()->for($workspace)->create();
    $tenant = Tenant::factory()->for($workspace)->create();
    $realUnit = Unit::factory()->create([
        'property_manager_id' => $workspace->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'tenant_id' => $tenant->id,
        'unit_name' => 'Cup Unit',
        'unit_address' => 'Cu Addr',
        'unit_custom_id' => null,
        'lease_start_date' => '2026-09-01',
        'lease_end_date' => '2026-11-28',
        'rental_active' => false,
    ]);
    $shell = Unit::factory()->create([
        'property_manager_id' => $workspace->id,
        'property_id' => $property->id,
        'landlord_id' => null,
        'tenant_id' => null,
        'unit_name' => 'Cu_Prop',
        'unit_address' => null,
        'unit_custom_id' => '12',
        'rental_active' => false,
    ]);
    $lease = UnitLease::query()->where('unit_id', $shell->id)->firstOrFail();

    app(PropertyPlaceholderRental::class)->collapsePlaceholderUnits($property);

    expect($property->units()->count())->toBe(1)
        ->and($realUnit->fresh()->unit_custom_id)->toBe('12')
        ->and($realUnit->fresh()->unit_name)->toBe('Cup Unit')
        ->and(Unit::query()->whereKey($shell->id)->exists())->toBeFalse()
        ->and($lease->fresh()->unit_id)->toBe($realUnit->id)
        ->and($lease->fresh()->landlord_id)->toBe($landlord->id)
        ->and($lease->fresh()->tenant_id)->toBe($tenant->id);
});

test('role manager rental portfolios page merges leftover single unit placeholder shells', function () {
    $roleManager = User::factory()->create();
    $roleManager->roles()->attach(Role::query()->where('number', AppRole::RoleManager->value)->first());
    PropertyManager::factory()->for($roleManager)->create();
    $roleManager = $roleManager->fresh(['roles', 'propertyManager']);

    $workspace = $roleManager->propertyManager;
    $property = Property::factory()->for($workspace)->create([
        'unit_configuration' => UnitConfiguration::Single,
        'building_nick_name' => 'MERGE',
    ]);
    $landlord = Landlord::factory()->for($workspace)->create();
    $realUnit = Unit::factory()->create([
        'property_manager_id' => $workspace->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'unit_name' => 'Lived-in',
        'unit_address' => '2 Lane',
        'unit_custom_id' => null,
    ]);
    Unit::factory()->create([
        'property_manager_id' => $workspace->id,
        'property_id' => $property->id,
        'landlord_id' => null,
        'unit_name' => 'MERGE',
        'unit_address' => null,
        'unit_custom_id' => '8',
        'rental_active' => false,
    ]);

    $this->actingAs($roleManager)
        ->get(route('rental-portfolios.index'))
        ->assertSuccessful();

    expect($property->units()->count())->toBe(1)
        ->and($realUnit->fresh()->unit_custom_id)->toBe('8');
});
