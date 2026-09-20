<?php

use App\Enums\AppRole;
use App\Enums\LicenceTier;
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

/**
 * @return array{0: User, 1: PropertyManager, 2: Property, 3: Landlord, 4: Tenant}
 */
function unitDeleteManager(UnitConfiguration $configuration = UnitConfiguration::Multiple): array
{
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    $workspace = PropertyManager::factory()->for($user)->create();
    $workspace->applyLicence(LicenceTier::Five);
    $property = Property::factory()->for($workspace)->create([
        'unit_configuration' => $configuration,
        'building_nick_name' => 'DEL-1',
        'building_name' => 'Delete House',
    ]);
    $landlord = Landlord::factory()->for($workspace)->create();
    $tenant = Tenant::factory()->for($workspace)->create();

    return [$user->fresh(['propertyManager', 'roles']), $workspace->fresh(), $property, $landlord, $tenant];
}

test('multi unit physical edit page has a delete property control', function () {
    [$user, $workspace, $property, $landlord] = unitDeleteManager();
    $unit = Unit::factory()->create([
        'property_manager_id' => $workspace->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'unit_name' => 'Shop A',
        'unit_custom_id' => '1',
    ]);
    $user = $user->fresh(['propertyManager', 'roles']);
    activateRentalPortfolioFor($user, [$unit]);

    $this->actingAs($user)
        ->get(route('properties.units.edit', [$property, $unit]))
        ->assertSuccessful()
        ->assertSee('Delete property')
        ->assertSee('Related lease IDs will be kept with status Deleted.');
});

test('deleting one unit from a multi unit property keeps the property and marks lease ids deleted prop', function () {
    [$user, $workspace, $property, $landlord, $tenant] = unitDeleteManager();
    $keep = Unit::factory()->create([
        'property_manager_id' => $workspace->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'unit_name' => 'Keep',
        'unit_custom_id' => '1',
        'rental_active' => true,
        'lease_start_date' => '2026-01-01',
        'lease_end_date' => '2026-12-31',
        'tenant_id' => $tenant->id,
    ]);
    $remove = Unit::factory()->create([
        'property_manager_id' => $workspace->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'unit_name' => 'Remove',
        'unit_address' => 'First floor',
        'unit_custom_id' => '2',
        'rental_active' => true,
        'lease_start_date' => '2026-01-01',
        'lease_end_date' => '2026-12-31',
        'tenant_id' => $tenant->id,
    ]);
    $user = $user->fresh(['propertyManager', 'roles']);
    activateRentalPortfolioFor($user, [$keep, $remove]);
    $removedLease = UnitLease::query()->where('unit_id', $remove->id)->firstOrFail();

    $this->actingAs($user)
        ->delete(route('units.destroy', $remove))
        ->assertRedirect(route('property-details.index'));

    expect(Unit::query()->whereKey($remove->id)->exists())->toBeFalse()
        ->and(Unit::query()->whereKey($keep->id)->exists())->toBeTrue()
        ->and(Property::query()->whereKey($property->id)->exists())->toBeTrue();

    $removedLease->refresh();

    expect($removedLease->property_deleted)->toBeTrue()
        ->and($removedLease->property_id)->toBeNull()
        ->and($removedLease->unit_id)->toBeNull()
        ->and($removedLease->rental_active)->toBeFalse()
        ->and($removedLease->rental_id)->toBe('2')
        ->and($removedLease->currentLeaseStatus())->toBe('deleted_prop')
        ->and($removedLease->leaseStatusLabel())->toBe('Deleted')
        ->and($removedLease->propertyNickName())->toBe('DEL-1')
        ->and($removedLease->unitDisplayName())->toBe('Remove');

    $this->actingAs($user)
        ->get(route('property-details.rental-ids', ['status' => 'deleted_prop']))
        ->assertSuccessful()
        ->assertSee('Deleted')
        ->assertSee('Lease ID 2')
        ->assertSee('DEL-1')
        ->assertDontSee('Lease ID 1');

    $this->actingAs($user)
        ->get(route('property-details.index'))
        ->assertSuccessful()
        ->assertSee('Keep')
        ->assertSee('Lease ID 1')
        ->assertDontSee('Remove')
        ->assertDontSee('Lease ID 2');
});

test('deleting the last property of a building keeps the building', function () {
    [$user, $workspace, $property, $landlord, $tenant] = unitDeleteManager();
    $unit = Unit::factory()->create([
        'property_manager_id' => $workspace->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'tenant_id' => $tenant->id,
        'unit_name' => 'Only',
        'unit_custom_id' => '3',
        'rental_active' => true,
        'lease_start_date' => '2026-01-01',
        'lease_end_date' => '2026-12-31',
    ]);
    $user = $user->fresh(['propertyManager', 'roles']);
    activateRentalPortfolioFor($user, [$unit]);
    $lease = UnitLease::query()->where('unit_id', $unit->id)->firstOrFail();

    $this->actingAs($user)
        ->delete(route('units.destroy', $unit))
        ->assertRedirect(route('property-details.index'));

    expect(Property::query()->whereKey($property->id)->exists())->toBeTrue()
        ->and(Unit::query()->whereKey($unit->id)->exists())->toBeFalse();

    $lease->refresh();

    expect($lease->property_deleted)->toBeTrue()
        ->and($lease->rental_id)->toBe('3')
        ->and($lease->leaseStatusLabel())->toBe('Deleted');

    $this->actingAs($user)
        ->get(route('property-details.index'))
        ->assertSuccessful()
        ->assertDontSee('Only')
        ->assertDontSee('Lease ID 3');
});

test('deleting a property keeps the building', function () {
    [$user, $workspace, $property, $landlord, $tenant] = unitDeleteManager(UnitConfiguration::Single);
    $unit = Unit::factory()->create([
        'property_manager_id' => $workspace->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'tenant_id' => $tenant->id,
        'unit_name' => 'Cottage',
        'unit_custom_id' => '4',
        'rental_active' => true,
        'lease_start_date' => '2026-01-01',
        'lease_end_date' => '2026-12-31',
    ]);
    $user = $user->fresh(['propertyManager', 'roles']);
    activateRentalPortfolioFor($user, [$unit]);
    $lease = UnitLease::query()->where('unit_id', $unit->id)->firstOrFail();

    $this->actingAs($user)
        ->get(route('properties.edit', $property))
        ->assertSuccessful()
        ->assertDontSee('Delete this unit and the property?');

    $this->actingAs($user)
        ->get(route('properties.units.edit', [$property, $unit]))
        ->assertSuccessful()
        ->assertSee('Delete property')
        ->assertSee('The building will be kept.');

    $this->actingAs($user)
        ->get(route('units.edit', $unit))
        ->assertSuccessful()
        ->assertDontSee('Delete property');

    $this->actingAs($user)
        ->get(route('units.edit', ['unit' => $unit, 'lease_mode' => 'edit']))
        ->assertSuccessful()
        ->assertDontSee('Delete property');

    $this->actingAs($user)
        ->delete(route('units.destroy', $unit))
        ->assertRedirect(route('property-details.index'));

    expect(Property::query()->whereKey($property->id)->exists())->toBeTrue()
        ->and(Unit::query()->whereKey($unit->id)->exists())->toBeFalse();

    $lease->refresh();

    expect($lease->property_deleted)->toBeTrue()
        ->and($lease->currentLeaseStatus())->toBe('deleted_prop')
        ->and($workspace->fresh()->activeRentalCount())->toBe(0);
});

test('deleting a building keeps all related lease ids as deleted prop', function () {
    [$user, $workspace, $property, $landlord] = unitDeleteManager();
    $first = Unit::factory()->create([
        'property_manager_id' => $workspace->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'unit_name' => 'A',
        'unit_custom_id' => '10',
    ]);
    $second = Unit::factory()->create([
        'property_manager_id' => $workspace->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'unit_name' => 'B',
        'unit_custom_id' => '11',
    ]);
    $user = $user->fresh(['propertyManager', 'roles']);
    activateRentalPortfolioFor($user, [$first, $second]);

    $this->actingAs($user)
        ->delete(route('properties.destroy', $property))
        ->assertRedirect(route('properties.index'));

    expect(Property::query()->whereKey($property->id)->exists())->toBeFalse()
        ->and(UnitLease::query()->where('rental_id', '10')->first()->property_deleted)->toBeTrue()
        ->and(UnitLease::query()->where('rental_id', '11')->first()->property_deleted)->toBeTrue()
        ->and(UnitLease::query()->where('rental_id', '10')->first()->leaseStatusLabel())->toBe('Deleted');

    $this->actingAs($user)
        ->get(route('property-details.index'))
        ->assertSuccessful()
        ->assertDontSee('Lease ID 10')
        ->assertDontSee('Lease ID 11');
});
