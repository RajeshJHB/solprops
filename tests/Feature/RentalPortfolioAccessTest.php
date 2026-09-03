<?php

use App\Enums\AppRole;
use App\Enums\UnitConfiguration;
use App\Models\Landlord;
use App\Models\Property;
use App\Models\PropertyManager;
use App\Models\Role;
use App\Models\Tenant;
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

function accessManager(string $nickname = 'Workspace'): User
{
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    PropertyManager::factory()->for($user)->create(['nickname' => $nickname]);

    return $user->fresh(['propertyManager', 'roles']);
}

function seededLeaseFor(User $user, string $rentalId = '1', string $building = 'Alpha'): UnitLease
{
    $workspace = $user->propertyManager;
    $property = Property::factory()->for($workspace)->create([
        'building_name' => $building,
        'building_nick_name' => substr($building, 0, 8),
        'unit_configuration' => UnitConfiguration::Single,
    ]);
    $landlord = Landlord::factory()->for($workspace)->create();
    $tenant = Tenant::factory()->for($workspace)->create();
    $unit = Unit::factory()->create([
        'property_manager_id' => $workspace->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'tenant_id' => $tenant->id,
        'unit_custom_id' => $rentalId,
        'lease_start_date' => '2026-01-01',
        'lease_end_date' => '2026-12-31',
        'rental_active' => true,
    ]);

    return UnitLease::query()->where('unit_id', $unit->id)->firstOrFail();
}

test('without an active rental portfolio property details and rental ids are empty', function () {
    $user = accessManager();
    seededLeaseFor($user, '9', 'Hidden Building');

    $this->actingAs($user)
        ->get(route('property-details.index'))
        ->assertSuccessful()
        ->assertDontSee('Hidden Building');

    $this->actingAs($user)
        ->get(route('property-details.rental-ids'))
        ->assertSuccessful()
        ->assertDontSee('Rental ID 9')
        ->assertDontSee('>9<');
});

test('active rental portfolio limits buildings and rental ids to its leases', function () {
    $user = accessManager();
    $visible = seededLeaseFor($user, '1', 'Visible Building');
    $hidden = seededLeaseFor($user, '2', 'Other Building');

    activateRentalPortfolioFor($user, [$visible], 'Only One');

    $this->actingAs($user->fresh(['roles', 'activeRentalPortfolio']))
        ->get(route('property-details.index'))
        ->assertSuccessful()
        ->assertSee('Visible Building')
        ->assertDontSee('Other Building');

    $this->actingAs($user->fresh(['roles', 'activeRentalPortfolio']))
        ->get(route('property-details.rental-ids'))
        ->assertSuccessful()
        ->assertSee($visible->rentalIdLabel())
        ->assertDontSee($hidden->rentalIdLabel());
});

test('user cannot open a unit outside the active rental portfolio', function () {
    $user = accessManager();
    $visible = seededLeaseFor($user, '3', 'In Portfolio');
    $hidden = seededLeaseFor($user, '4', 'Out Portfolio');
    activateRentalPortfolioFor($user, [$visible]);

    $this->actingAs($user->fresh(['roles', 'activeRentalPortfolio']))
        ->get(route('units.edit', $hidden->unit_id))
        ->assertNotFound();
});

test('bank create requires an active rental portfolio', function () {
    $user = accessManager();

    $this->actingAs($user)
        ->post(route('banks.store'), [
            'name' => 'Blocked Bank',
            'branch_code' => '123456',
            'swift_code' => null,
            'note' => null,
        ])
        ->assertForbidden();
});

test('bank create succeeds for the active portfolio workspace', function () {
    $user = accessManager();
    activateRentalPortfolioFor($user);

    $this->actingAs($user->fresh(['roles', 'activeRentalPortfolio', 'propertyManager']))
        ->post(route('banks.store'), [
            'name' => 'Scoped Bank',
            'branch_code' => '123456',
            'swift_code' => null,
            'note' => null,
        ])
        ->assertRedirect(route('banks.index'));

    $this->assertDatabaseHas('banks', [
        'name' => 'Scoped Bank',
        'property_manager_id' => $user->propertyManager->id,
    ]);
});
