<?php

use App\Enums\AppRole;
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

function propertyCreateManager(): User
{
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    PropertyManager::factory()->for($user)->create();

    $user = $user->fresh(['propertyManager', 'roles']);
    activateRentalPortfolioFor($user);

    return $user->fresh(['propertyManager', 'roles', 'activeRentalPortfolio']);
}

test('add property asks for a building first when none exist', function () {
    $user = propertyCreateManager();

    $this->actingAs($user)
        ->get(route('property-details.create'))
        ->assertSuccessful()
        ->assertSee('Add a building before you can add a property')
        ->assertDontSee('Save property')
        ->assertDontSee('None');
});

test('creating a building does not create a lease id', function () {
    $user = propertyCreateManager();

    $this->actingAs($user)
        ->post(route('properties.store'), [
            'building_name' => 'Harbour View',
            'building_nick_name' => 'HAR-1',
            'building_address' => '9 Quay Street',
            'note' => null,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $property = Property::query()->where('building_nick_name', 'HAR-1')->firstOrFail();

    expect($property->units()->exists())->toBeFalse()
        ->and(UnitLease::query()->where('property_id', $property->id)->exists())->toBeFalse();
});

test('adding a property with a building copies the building address and creates a lease id', function () {
    $user = propertyCreateManager();
    $workspace = $user->propertyManager;
    $building = Property::factory()->for($workspace)->create([
        'building_name' => 'River House',
        'building_nick_name' => 'RIVER',
        'building_address' => '12 River Road',
        'rental_portfolio_id' => $user->active_rental_portfolio_id,
    ]);
    $landlord = Landlord::factory()->for($workspace)->create();

    $this->actingAs($user)
        ->get(route('property-details.create'))
        ->assertSuccessful()
        ->assertDontSee('None')
        ->assertSee('Select…')
        ->assertSee('Main address')
        ->assertSee('Billing Ref');

    $this->actingAs($user)
        ->post(route('property-details.store'), [
            'property_id' => $building->id,
            'landlord_id' => $landlord->id,
            'main_address' => 'ignored tamper',
            'unit_name' => 'Flat 2',
            'unit_address' => 'Unit 2',
            'unit_size' => '60m2',
        ])
        ->assertRedirect(route('property-details.index'))
        ->assertSessionHasNoErrors();

    $unit = Unit::query()->where('unit_address', 'Unit 2')->firstOrFail();
    $lease = UnitLease::query()->where('unit_id', $unit->id)->firstOrFail();

    expect($unit->property_id)->toBe($building->id)
        ->and($unit->main_address)->toBe('12 River Road')
        ->and($unit->unit_address)->toBe('Unit 2')
        ->and($unit->unit_custom_id)->toBe($lease->rental_id)
        ->and($unit->rental_active)->toBeFalse()
        ->and($user->fresh()->activeRentalPortfolio->unitLeases()->whereKey($lease->id)->exists())->toBeTrue();
});

test('adding a property requires a building', function () {
    $user = propertyCreateManager();
    $landlord = Landlord::factory()->for($user->propertyManager)->create();

    $this->actingAs($user)
        ->from(route('property-details.create'))
        ->post(route('property-details.store'), [
            'property_id' => null,
            'landlord_id' => $landlord->id,
            'main_address' => '88 Standalone Lane',
            'unit_name' => 'Cottage',
            'unit_address' => 'Main dwelling',
        ])
        ->assertRedirect(route('property-details.create'))
        ->assertSessionHasErrors('property_id');

    expect(Unit::query()->where('unit_address', 'Main dwelling')->exists())->toBeFalse();
});

test('billing ref must be unique for a building', function () {
    $user = propertyCreateManager();
    $workspace = $user->propertyManager;
    $building = Property::factory()->for($workspace)->create([
        'building_address' => '1 Same Street',
    ]);
    $landlord = Landlord::factory()->for($workspace)->create();
    Unit::factory()->create([
        'property_manager_id' => $workspace->id,
        'property_id' => $building->id,
        'landlord_id' => $landlord->id,
        'main_address' => '1 Same Street',
        'unit_address' => 'Shop A',
        'unit_custom_id' => '1',
    ]);

    $this->actingAs($user)
        ->from(route('property-details.create'))
        ->post(route('property-details.store'), [
            'property_id' => $building->id,
            'landlord_id' => $landlord->id,
            'unit_name' => 'Shop A',
            'unit_address' => 'Shop A',
        ])
        ->assertRedirect(route('property-details.create'))
        ->assertSessionHasErrors('unit_address');
});
