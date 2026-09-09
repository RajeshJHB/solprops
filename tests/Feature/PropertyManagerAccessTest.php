<?php

use App\Enums\AppRole;
use App\Enums\UnitConfiguration;
use App\Models\Landlord;
use App\Models\Property;
use App\Models\PropertyManager;
use App\Models\Role;
use App\Models\Unit;
use App\Models\UnitLease;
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

test('role managers without a portfolio are provisioned when visiting portfolio pages', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::RoleManager->value)->first());

    expect($user->isPropertyManager())->toBeFalse()
        ->and($user->propertyManager)->toBeNull();

    $this->actingAs($user)
        ->get(route('banks.index'))
        ->assertSuccessful();

    $user->refresh();

    expect($user->isPropertyManager())->toBeTrue()
        ->and($user->propertyManager)->not->toBeNull()
        ->and($user->propertyManager->max_properties)->toBe(1);
});

test('role managers without an active portfolio can view all buildings', function () {
    $roleManager = User::factory()->create();
    $roleManager->roles()->attach(Role::query()->where('number', AppRole::RoleManager->value)->first());

    $owner = User::factory()->create();
    $owner->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    $workspace = PropertyManager::factory()->for($owner)->create();
    $property = Property::factory()->for($workspace)->create([
        'building_name' => 'Hidden From Scope',
        'building_nick_name' => 'HIDE-1',
    ]);

    $this->actingAs($roleManager)
        ->get(route('properties.index'))
        ->assertSuccessful();

    // Visiting banks provisions Role Manager as PM; properties should still be global.
    $this->actingAs($roleManager->fresh(['roles', 'propertyManager']))
        ->get(route('properties.index'))
        ->assertSuccessful()
        ->assertSee('Hidden From Scope')
        ->assertSee('HIDE-1')
        ->assertSee('Viewing all buildings across every workspace.');

    $this->actingAs($roleManager->fresh(['roles', 'propertyManager']))
        ->get(route('properties.show', $property))
        ->assertSuccessful()
        ->assertSee('Hidden From Scope');
});

test('role manager with an active portfolio only sees that workspace on buildings and properties', function () {
    $roleManager = User::factory()->create();
    $roleManager->roles()->attach(Role::query()->where('number', AppRole::RoleManager->value)->first());

    $this->actingAs($roleManager)->get(route('banks.index'));
    $roleManager = $roleManager->fresh(['roles', 'propertyManager']);

    $ownBuilding = Property::factory()->for($roleManager->propertyManager)->create([
        'building_name' => 'Admin Cottage',
        'building_nick_name' => 'ADMIN',
        'unit_configuration' => UnitConfiguration::Single,
    ]);
    $ownLandlord = Landlord::factory()->for($roleManager->propertyManager)->create();
    $ownUnit = Unit::factory()->create([
        'property_manager_id' => $roleManager->propertyManager->id,
        'property_id' => $ownBuilding->id,
        'landlord_id' => $ownLandlord->id,
        'unit_name' => 'Admin Flat',
        'unit_custom_id' => '1',
        'lease_start_date' => '2026-01-01',
        'lease_end_date' => '2026-12-31',
        'rental_active' => true,
    ]);
    $ownLease = UnitLease::query()->where('unit_id', $ownUnit->id)->firstOrFail();
    $portfolio = activateRentalPortfolioFor($roleManager, [$ownLease], 'Admin Only');

    Property::factory()->for($roleManager->propertyManager)->create([
        'building_name' => 'New State',
        'building_nick_name' => 'Empty Buildings',
        'unit_configuration' => UnitConfiguration::Single,
    ]);
    Property::factory()->for($roleManager->propertyManager)->create([
        'building_name' => 'This Profile Shell',
        'building_nick_name' => 'PROFILE',
        'unit_configuration' => UnitConfiguration::Single,
        'rental_portfolio_id' => $portfolio->id,
    ]);

    $extraBuilding = Property::factory()->for($roleManager->propertyManager)->create([
        'building_name' => 'Extra Workspace Block',
        'building_nick_name' => 'EXTRA',
        'unit_configuration' => UnitConfiguration::Single,
    ]);
    Unit::factory()->create([
        'property_manager_id' => $roleManager->propertyManager->id,
        'property_id' => $extraBuilding->id,
        'landlord_id' => $ownLandlord->id,
        'unit_name' => 'Extra Flat',
        'unit_custom_id' => '2',
        'lease_start_date' => '2026-01-01',
        'lease_end_date' => '2026-12-31',
        'rental_active' => true,
    ]);

    $owner = User::factory()->create();
    $owner->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    $otherWorkspace = PropertyManager::factory()->for($owner)->create();
    $otherBuilding = Property::factory()->for($otherWorkspace)->create([
        'building_name' => 'Other Workspace Tower',
        'building_nick_name' => 'OTHER',
        'unit_configuration' => UnitConfiguration::Single,
    ]);
    $otherLandlord = Landlord::factory()->for($otherWorkspace)->create();
    Unit::factory()->create([
        'property_manager_id' => $otherWorkspace->id,
        'property_id' => $otherBuilding->id,
        'landlord_id' => $otherLandlord->id,
        'unit_name' => 'Other Shop',
        'unit_custom_id' => '99',
        'lease_start_date' => '2026-01-01',
        'lease_end_date' => '2026-12-31',
        'rental_active' => true,
    ]);

    $roleManager = $roleManager->fresh(['roles', 'propertyManager', 'activeRentalPortfolio']);

    $this->actingAs($roleManager)
        ->get(route('properties.index'))
        ->assertSuccessful()
        ->assertSee('Admin Cottage')
        ->assertSee('(ADMIN)')
        ->assertSee('This Profile Shell')
        ->assertDontSee('New State')
        ->assertDontSee('Empty Buildings')
        ->assertDontSee('Extra Workspace Block')
        ->assertDontSee('Other Workspace Tower')
        ->assertDontSee('Viewing all buildings across every workspace.');

    $this->actingAs($roleManager)
        ->get(route('property-details.index'))
        ->assertSuccessful()
        ->assertSee('Admin Flat')
        ->assertSee('Admin Cottage')
        ->assertDontSee('Extra Flat')
        ->assertDontSee('Other Shop')
        ->assertDontSee('Other Workspace Tower');
});
