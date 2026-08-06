<?php

use App\Enums\AppRole;
use App\Enums\LeaseEndReason;
use App\Enums\LicenceTier;
use App\Enums\UnitConfiguration;
use App\Models\Landlord;
use App\Models\Property;
use App\Models\PropertyManager;
use App\Models\RentalPortfolio;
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

function roleManagerUser(): User
{
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::RoleManager->value)->first());

    return $user->fresh(['roles']);
}

function propertyManagerWithLeases(): array
{
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    $workspace = PropertyManager::factory()->for($user)->create();
    $workspace->applyLicence(LicenceTier::Five);
    $property = Property::factory()->for($workspace)->create([
        'unit_configuration' => UnitConfiguration::Multiple,
    ]);
    $landlord = Landlord::factory()->for($workspace)->create();
    $tenant = Tenant::factory()->for($workspace)->create();

    $unitA = Unit::factory()->create([
        'property_manager_id' => $workspace->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'tenant_id' => $tenant->id,
        'unit_custom_id' => '1',
        'unit_name' => 'Shop A',
        'month_to_month' => true,
        'month_to_month_start_date' => '2026-07-01',
        'rental_active' => true,
    ]);

    Unit::factory()->create([
        'property_manager_id' => $workspace->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'tenant_id' => $tenant->id,
        'unit_custom_id' => '2',
        'unit_name' => 'Shop B',
        'month_to_month' => true,
        'month_to_month_start_date' => '2026-07-01',
        'rental_active' => true,
    ]);

    $workspace->update(['rental_id_sequence' => 2]);

    return [
        $user->fresh(['propertyManager', 'roles']),
        $workspace->fresh(),
        UnitLease::query()->where('rental_id', '1')->firstOrFail(),
        UnitLease::query()->where('rental_id', '2')->firstOrFail(),
        $landlord,
        $tenant,
        $property,
        $unitA,
    ];
}

test('rental portfolios page lists all rental ids for role managers', function () {
    $roleManager = roleManagerUser();
    [, , $leaseA, $leaseB] = propertyManagerWithLeases();

    $this->actingAs($roleManager)
        ->get(route('rental-portfolios.index'))
        ->assertSuccessful()
        ->assertSee('All rental IDs')
        ->assertSee($leaseA->rentalIdLabel())
        ->assertSee($leaseB->rentalIdLabel())
        ->assertSee('Allocate to user');
});

test('role managers can create a rental portfolio from selected rental ids and assign a user', function () {
    $roleManager = roleManagerUser();
    [, , $leaseA, $leaseB] = propertyManagerWithLeases();
    $assignee = User::factory()->create();

    $this->actingAs($roleManager)
        ->post(route('rental-portfolios.store'), [
            'name' => 'Billing West',
            'unit_lease_ids' => [$leaseA->id, $leaseB->id],
            'user_id' => $assignee->id,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $portfolio = RentalPortfolio::query()->where('name', 'Billing West')->first();

    expect($portfolio)->not->toBeNull()
        ->and($portfolio->unitLeases()->count())->toBe(2)
        ->and($portfolio->users()->pluck('users.id')->all())->toBe([$assignee->id]);
});

test('property managers cannot open rental portfolios', function () {
    [$pm] = propertyManagerWithLeases();

    $this->actingAs($pm)
        ->get(route('rental-portfolios.index'))
        ->assertForbidden();
});

test('renewing a lease keeps the old rental id in the portfolio and auto adds the new id', function () {
    $roleManager = roleManagerUser();
    [$pm, $workspace, $leaseA, , $landlord, $tenant, $property, $unitA] = propertyManagerWithLeases();

    $this->actingAs($roleManager)
        ->post(route('rental-portfolios.store'), [
            'name' => 'Shop History',
            'unit_lease_ids' => [$leaseA->id],
            'user_id' => $pm->id,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $portfolio = RentalPortfolio::query()->where('name', 'Shop History')->firstOrFail();

    $this->actingAs($pm)
        ->post(route('units.deactivate', $unitA), [
            'lease_deactivated_on' => '2026-07-10',
            'lease_end_reason' => LeaseEndReason::MonthToMonthEnded->value,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->actingAs($pm)
        ->put(route('units.update', $unitA), [
            'property_id' => $property->id,
            'landlord_id' => $landlord->id,
            'tenant_id' => $tenant->id,
            'renewing' => '1',
            'month_to_month' => '1',
            'month_to_month_start_date' => '2026-08-01',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($unitA->fresh()->unit_custom_id)->toBe('3')
        ->and($portfolio->fresh()->unitLeases()->pluck('rental_id')->sort()->values()->all())->toBe(['1', '3']);
});

test('active rental id creation is blocked when licence limit is reached', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    $workspace = PropertyManager::factory()->for($user)->create();
    $workspace->applyLicence(LicenceTier::One);
    $property = Property::factory()->for($workspace)->create([
        'unit_configuration' => UnitConfiguration::Multiple,
    ]);
    $landlord = Landlord::factory()->for($workspace)->create();
    $tenant = Tenant::factory()->for($workspace)->create();

    Unit::factory()->create([
        'property_manager_id' => $workspace->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'tenant_id' => $tenant->id,
        'unit_custom_id' => '1',
        'month_to_month' => true,
        'month_to_month_start_date' => '2026-07-01',
        'rental_active' => true,
    ]);

    $secondUnit = Unit::factory()->create([
        'property_manager_id' => $workspace->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'tenant_id' => null,
        'unit_address' => 'Shop B Unique',
        'unit_custom_id' => null,
        'rental_active' => false,
        'month_to_month' => false,
    ]);

    $this->actingAs($user->fresh(['propertyManager', 'roles']))
        ->put(route('units.update', $secondUnit), [
            'property_id' => $property->id,
            'landlord_id' => $landlord->id,
            'tenant_id' => $tenant->id,
            'month_to_month' => '1',
            'month_to_month_start_date' => '2026-07-01',
        ])
        ->assertRedirect()
        ->assertSessionHas('error');

    expect($secondUnit->fresh()->unit_custom_id)->toBeNull()
        ->and($workspace->fresh()->activeRentalCount())->toBe(1);
});
