<?php

use App\Enums\AppRole;
use App\Enums\LeaseEndReason;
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

test('lease id is sequential per portfolio and only issued when active', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    $portfolio = PropertyManager::factory()->for($user)->create();

    expect(Unit::resolveRentalId($portfolio->id, rentalActive: false, leaseDeactivated: false))->toBeNull()
        ->and(Unit::resolveRentalId($portfolio->id, rentalActive: true, leaseDeactivated: true))->toBeNull()
        ->and(Unit::resolveRentalId($portfolio->id, rentalActive: true, leaseDeactivated: true, existingRentalId: '5'))->toBe('5')
        ->and(Unit::resolveRentalId($portfolio->id, rentalActive: true, leaseDeactivated: false))->toBe('1');

    $portfolio->refresh();

    expect($portfolio->rental_id_sequence)->toBe(1)
        ->and(Unit::resolveRentalId($portfolio->id, rentalActive: true, leaseDeactivated: false))->toBe('2')
        ->and(Unit::resolveRentalId($portfolio->id, rentalActive: true, leaseDeactivated: false, existingRentalId: '1'))->toBe('1');
});

test('lease id is kept after deactivation and a new number is issued on reactivation', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    $portfolio = PropertyManager::factory()->for($user)->create();
    $property = Property::factory()->for($portfolio)->create();
    $landlord = Landlord::factory()->for($portfolio)->create();
    $tenant = Tenant::factory()->for($portfolio)->create();

    $unit = Unit::factory()->create([
        'property_manager_id' => $portfolio->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'tenant_id' => $tenant->id,
        'unit_address' => 'Shop A',
        'unit_custom_id' => '1',
        'rental_active' => true,
        'month_to_month' => true,
        'month_to_month_start_date' => '2026-07-01',
    ]);

    $portfolio->update(['rental_id_sequence' => 1]);

    $user = $user->fresh(['propertyManager', 'roles']);
    activateRentalPortfolioFor($user, [$unit]);

    expect($unit->rentalIdLabel())->toBe('Lease ID 1');

    $this->actingAs($user)
        ->post(route('units.deactivate', $unit), [
            'lease_deactivated_on' => '2026-07-10',
            'lease_end_reason' => LeaseEndReason::MonthToMonthEnded->value,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $unit->refresh();

    expect($unit->unit_custom_id)->toBe('1')
        ->and($unit->lease_deactivated)->toBeTrue()
        ->and($unit->currentLeaseStatus())->toBe('inactive');

    $this->actingAs($user)
        ->put(route('units.update', $unit), [
            'property_id' => $property->id,
            'landlord_id' => $landlord->id,
            'tenant_id' => $tenant->id,
            'unit_address' => 'Shop A',
            'renewing' => '1',
            'month_to_month' => '1',
            'month_to_month_start_date' => '2026-07-01',
            'lounge' => '1',
            'kitchen' => '1',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $unit->refresh();

    expect($unit->lease_deactivated)->toBeFalse()
        ->and($unit->rental_active)->toBeTrue()
        ->and($unit->unit_custom_id)->toBe('2')
        ->and($unit->rentalIdLabel())->toBe('Lease ID 2');

    expect(UnitLease::query()->where('rental_id', '1')->where('lease_deactivated', true)->exists())->toBeTrue()
        ->and(UnitLease::query()->where('rental_id', '2')->where('rental_active', true)->exists())->toBeTrue();
});

test('saving a renewed lease can keep the current lease id', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    $portfolio = PropertyManager::factory()->for($user)->create();
    $property = Property::factory()->for($portfolio)->create();
    $landlord = Landlord::factory()->for($portfolio)->create();
    $tenant = Tenant::factory()->for($portfolio)->create();

    $unit = Unit::factory()->create([
        'property_manager_id' => $portfolio->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'tenant_id' => $tenant->id,
        'unit_address' => 'Shop A',
        'unit_custom_id' => '1',
        'rental_active' => true,
        'month_to_month' => true,
        'month_to_month_start_date' => '2026-07-01',
    ]);

    $portfolio->update(['rental_id_sequence' => 1]);

    $user = $user->fresh(['propertyManager', 'roles']);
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
            'rental_id_action' => 'keep',
            'month_to_month' => '1',
            'month_to_month_start_date' => '2026-07-01',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($unit->fresh()->unit_custom_id)->toBe('1')
        ->and($unit->fresh()->lease_deactivated)->toBeFalse()
        ->and($unit->fresh()->rental_active)->toBeTrue();
});

test('expired leases keep their lease id', function () {
    expect(Unit::resolveRentalId(
        propertyManagerId: 1,
        rentalActive: false,
        leaseDeactivated: false,
        existingRentalId: '5',
    ))->toBe('5');
});
