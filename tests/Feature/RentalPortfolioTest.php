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

test('rental portfolios page lists all lease ids for role managers', function () {
    $roleManager = roleManagerUser();
    [, , $leaseA, $leaseB] = propertyManagerWithLeases();

    $this->actingAs($roleManager)
        ->get(route('rental-portfolios.index'))
        ->assertSuccessful()
        ->assertSee('All Lease IDs')
        ->assertSee($leaseA->rentalIdLabel())
        ->assertSee($leaseB->rentalIdLabel())
        ->assertDontSee('Rental ID')
        ->assertSee('Allocate to user')
        ->assertDontSee('Existing portfolios')
        ->assertSee('data-sort-key="rental_id"', false)
        ->assertSee('data-sort-key="workspace"', false)
        ->assertSee('data-sort-key="property"', false)
        ->assertSee('data-sort-key="unit"', false)
        ->assertSee('data-sort-key="tenant"', false)
        ->assertSee('data-sort-key="status"', false);
});

test('role managers can create a rental portfolio from selected lease ids and assign a user', function () {
    $roleManager = roleManagerUser();
    [, , $leaseA, $leaseB] = propertyManagerWithLeases();
    $assignee = User::factory()->create();

    $response = $this->actingAs($roleManager)
        ->post(route('rental-portfolios.store'), [
            'name' => 'Billing West',
            'unit_lease_ids' => [$leaseA->id, $leaseB->id],
            'user_id' => $assignee->id,
        ])
        ->assertSessionHasNoErrors();

    $portfolio = RentalPortfolio::query()->where('name', 'Billing West')->first();

    $response->assertRedirect(route('rental-portfolios.index', [
        'user_id' => $assignee->id,
        'portfolio_id' => $portfolio->id,
    ]));

    expect($portfolio)->not->toBeNull()
        ->and($portfolio->unitLeases()->count())->toBe(2)
        ->and($portfolio->users()->pluck('users.id')->all())->toBe([$assignee->id]);
});

test('index embeds all portfolios and lease ids for each user', function () {
    $roleManager = roleManagerUser();
    [$pm, , $leaseA, $leaseB] = propertyManagerWithLeases();

    $first = RentalPortfolio::factory()->create([
        'property_manager_id' => $pm->propertyManager->id,
        'name' => 'Alpha Set',
        'created_by' => $roleManager->id,
    ]);
    $first->unitLeases()->attach([$leaseA->id]);
    $first->assignUser($pm, $roleManager);

    $second = RentalPortfolio::factory()->create([
        'property_manager_id' => $pm->propertyManager->id,
        'name' => 'Beta Set',
        'created_by' => $roleManager->id,
    ]);
    $second->unitLeases()->attach([$leaseB->id]);
    $second->assignUser($pm, $roleManager);

    $this->actingAs($roleManager)
        ->get(route('rental-portfolios.index'))
        ->assertSuccessful()
        ->assertSee('New')
        ->assertSee('Delete')
        ->assertSee('Cancel')
        ->assertDontSee('Create new portfolio')
        ->assertSee('Alpha Set', false)
        ->assertSee('Beta Set', false)
        ->assertSee('data-portfolios=', false)
        ->assertSee('unit_lease_ids', false)
        ->assertSee('rental-portfolios', false);
});

test('role managers can delete a portfolio from the index screen', function () {
    $roleManager = roleManagerUser();
    [$pm, , $leaseA] = propertyManagerWithLeases();

    $portfolio = RentalPortfolio::factory()->create([
        'property_manager_id' => $pm->propertyManager->id,
        'name' => 'Remove Me',
        'created_by' => $roleManager->id,
    ]);
    $portfolio->unitLeases()->attach([$leaseA->id]);
    $portfolio->assignUser($pm, $roleManager);
    $pm->forceFill(['active_rental_portfolio_id' => $portfolio->id])->save();

    $this->actingAs($roleManager)
        ->delete(route('rental-portfolios.destroy', $portfolio))
        ->assertRedirect(route('rental-portfolios.index', ['user_id' => $pm->id]))
        ->assertSessionHasNoErrors();

    expect(RentalPortfolio::query()->whereKey($portfolio->id)->exists())->toBeFalse()
        ->and($pm->fresh()->active_rental_portfolio_id)->toBeNull();
});

test('role managers can create a second portfolio for the same user', function () {
    $roleManager = roleManagerUser();
    [, , $leaseA, $leaseB] = propertyManagerWithLeases();
    $assignee = User::factory()->create();

    $this->actingAs($roleManager)
        ->post(route('rental-portfolios.store'), [
            'name' => 'First Book',
            'unit_lease_ids' => [$leaseA->id],
            'user_id' => $assignee->id,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->actingAs($roleManager)
        ->post(route('rental-portfolios.store'), [
            'name' => 'Second Book',
            'unit_lease_ids' => [$leaseB->id],
            'user_id' => $assignee->id,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($assignee->fresh()->rentalPortfolios()->pluck('name')->sort()->values()->all())
        ->toBe(['First Book', 'Second Book']);
});

test('role managers can update a portfolio from the index screen', function () {
    $roleManager = roleManagerUser();
    [$pm, , $leaseA, $leaseB] = propertyManagerWithLeases();

    $portfolio = RentalPortfolio::factory()->create([
        'property_manager_id' => $pm->propertyManager->id,
        'name' => 'Original Name',
        'created_by' => $roleManager->id,
    ]);
    $portfolio->unitLeases()->attach([$leaseA->id]);
    $portfolio->assignUser($pm, $roleManager);

    $this->actingAs($roleManager)
        ->put(route('rental-portfolios.update', $portfolio), [
            'name' => 'Renamed Set',
            'unit_lease_ids' => [$leaseA->id, $leaseB->id],
            'user_id' => $pm->id,
        ])
        ->assertRedirect(route('rental-portfolios.index', [
            'user_id' => $pm->id,
            'portfolio_id' => $portfolio->id,
        ]))
        ->assertSessionHasNoErrors();

    expect($portfolio->fresh()->name)->toBe('Renamed Set')
        ->and($portfolio->unitLeases()->pluck('unit_leases.id')->sort()->values()->all())
        ->toBe(collect([$leaseA->id, $leaseB->id])->sort()->values()->all());
});

test('index keeps the selected user loaded after redirect', function () {
    $roleManager = roleManagerUser();
    [$pm, , $leaseA] = propertyManagerWithLeases();

    $portfolio = RentalPortfolio::factory()->create([
        'property_manager_id' => $pm->propertyManager->id,
        'name' => 'Stay Here',
        'created_by' => $roleManager->id,
    ]);
    $portfolio->unitLeases()->attach([$leaseA->id]);
    $portfolio->assignUser($pm, $roleManager);

    $this->actingAs($roleManager)
        ->get(route('rental-portfolios.index', ['user_id' => $pm->id]))
        ->assertSuccessful()
        ->assertSee('value="'.$pm->id.'"', false)
        ->assertSee('selected', false)
        ->assertSee('disabled', false)
        ->assertSee('Save changes to this portfolio?', false);
});

test('property managers can open rental portfolios locked to themselves', function () {
    [$pm, , $leaseA, $leaseB] = propertyManagerWithLeases();
    $roleManager = roleManagerUser();

    $portfolio = RentalPortfolio::factory()->create([
        'property_manager_id' => $pm->propertyManager->id,
        'name' => 'Mine Only',
        'created_by' => $roleManager->id,
    ]);
    $portfolio->unitLeases()->attach([$leaseA->id]);
    $portfolio->assignUser($pm, $roleManager);

    $hidden = UnitLease::query()->whereKey($leaseB->id)->first();

    $this->actingAs($pm->fresh(['roles', 'propertyManager']))
        ->get(route('rental-portfolios.index'))
        ->assertSuccessful()
        ->assertSee('Manage your portfolios')
        ->assertSee($pm->name)
        ->assertSee($leaseA->rentalIdLabel())
        ->assertDontSee($hidden->rentalIdLabel())
        ->assertDontSee('Select user…')
        ->assertSee('Rental portfolios');
});

test('property managers cannot allocate a portfolio to another user', function () {
    [$pm, , $leaseA] = propertyManagerWithLeases();
    $other = User::factory()->create();
    $roleManager = roleManagerUser();

    $portfolio = RentalPortfolio::factory()->create([
        'property_manager_id' => $pm->propertyManager->id,
        'name' => 'Starter',
        'created_by' => $roleManager->id,
    ]);
    $portfolio->unitLeases()->attach([$leaseA->id]);
    $portfolio->assignUser($pm, $roleManager);

    $this->actingAs($pm->fresh(['roles', 'propertyManager']))
        ->post(route('rental-portfolios.store'), [
            'name' => 'Someone Else',
            'unit_lease_ids' => [$leaseA->id],
            'user_id' => $other->id,
        ])
        ->assertForbidden();
});

test('renewing a lease keeps the old lease id in the portfolio and auto adds the new id', function () {
    $roleManager = roleManagerUser();
    [$pm, $workspace, $leaseA, , $landlord, $tenant, $property, $unitA] = propertyManagerWithLeases();

    $this->actingAs($roleManager)
        ->post(route('rental-portfolios.store'), [
            'name' => 'Shop History',
            'unit_lease_ids' => [$leaseA->id],
            'user_id' => $pm->id,
        ])
        ->assertRedirect(route('rental-portfolios.index', [
            'user_id' => $pm->id,
            'portfolio_id' => RentalPortfolio::query()->where('name', 'Shop History')->value('id'),
        ]))
        ->assertSessionHasNoErrors();

    $portfolio = RentalPortfolio::query()->where('name', 'Shop History')->firstOrFail();
    $pm->forceFill(['active_rental_portfolio_id' => $portfolio->id])->save();

    $this->actingAs($pm->fresh(['roles', 'activeRentalPortfolio', 'propertyManager']))
        ->post(route('units.deactivate', $unitA), [
            'lease_deactivated_on' => '2026-07-10',
            'lease_end_reason' => LeaseEndReason::MonthToMonthEnded->value,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->actingAs($pm->fresh(['roles', 'activeRentalPortfolio', 'propertyManager']))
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

test('active lease id creation is blocked when licence limit is reached', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    $workspace = PropertyManager::factory()->for($user)->create();
    $workspace->applyLicence(LicenceTier::One);
    $property = Property::factory()->for($workspace)->create([
        'unit_configuration' => UnitConfiguration::Multiple,
    ]);
    $landlord = Landlord::factory()->for($workspace)->create();
    $tenant = Tenant::factory()->for($workspace)->create();

    $firstUnit = Unit::factory()->create([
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

    activateRentalPortfolioFor($user->fresh(['propertyManager']), [$firstUnit]);

    $this->actingAs($user->fresh(['propertyManager', 'roles', 'activeRentalPortfolio']))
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
