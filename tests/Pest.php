<?php

use App\Enums\AppRole;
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
use App\Models\UtilityProfile;
use App\Support\DefaultJournalTypes;
use Illuminate\Support\Collection;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
 // ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
*/

function invoiceManager(): User
{
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    PropertyManager::factory()->for($user)->create();

    return $user->fresh(['propertyManager', 'roles']);
}

/**
 * Create a leased unit for invoice tests.
 */
function invoiceLeaseFor(User $user, string $rentalId, string $building, ?Tenant $tenant = null): UnitLease
{
    $workspace = $user->propertyManager;
    $property = Property::factory()->for($workspace)->create([
        'building_name' => $building,
        'building_nick_name' => $building,
        'building_address' => '90 Blairgowrie Drive',
        'unit_configuration' => UnitConfiguration::Single,
    ]);
    $landlord = Landlord::factory()->for($workspace)->create();
    $tenant ??= Tenant::factory()->for($workspace)->create([
        'title' => null,
        'name' => 'Ivy',
        'middle_name' => null,
        'surname' => 'Invoice',
        'company_name' => null,
        'company_registration_number' => null,
        'tax_number' => null,
    ]);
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

    $lease = UnitLease::query()->where('unit_id', $unit->id)->firstOrFail();
    $profile = invoiceUtilityProfileFor($user);
    $lease->forceFill(['utility_profile_id' => $profile->id])->save();

    return $lease->fresh();
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function leaseScreenSavePayload(Unit $unit, array $overrides = []): array
{
    return array_merge([
        'property_id' => $unit->property_id,
        'landlord_id' => $unit->landlord_id,
        'manager_id' => $unit->manager_id,
        'tenant_id' => $unit->tenant_id,
        'for_business' => $unit->for_business ? '1' : '0',
        'business_name' => $unit->business_name,
        'editing' => '1',
        'rental_id_action' => 'keep',
        'lease_start_date' => $unit->lease_start_date?->format('Y-m-d'),
        'lease_end_date' => $unit->lease_end_date?->format('Y-m-d'),
        'utility_profile_id' => $unit->currentLease()?->utility_profile_id,
    ], $overrides);
}

function invoiceUtilityProfileFor(User $user, string $name = 'Capetown 2025'): UtilityProfile
{
    $workspace = $user->propertyManager
        ?? throw new RuntimeException('User needs a property manager workspace before creating a utility profile.');

    $profile = UtilityProfile::query()->firstOrCreate(
        [
            'property_manager_id' => $workspace->id,
            'name' => $name,
        ],
    );

    DefaultJournalTypes::ensureUtilitiesFor($profile);

    return $profile->fresh();
}

/**
 * @param  iterable<int, UnitLease|Unit|int>  $leasesOrUnits
 */
function activateRentalPortfolioFor(User $user, iterable $leasesOrUnits = [], ?string $name = null): RentalPortfolio
{
    $workspace = $user->propertyManager
        ?? throw new RuntimeException('User needs a property manager workspace before activating a rental portfolio.');

    $leaseIds = Collection::make($leasesOrUnits)
        ->map(function (mixed $item): ?int {
            if ($item instanceof UnitLease) {
                return $item->id;
            }

            if ($item instanceof Unit) {
                return UnitLease::query()->where('unit_id', $item->id)->value('id');
            }

            return is_numeric($item) ? (int) $item : null;
        })
        ->filter()
        ->values();

    $portfolio = RentalPortfolio::factory()->create([
        'property_manager_id' => $workspace->id,
        'name' => $name ?? ('Portfolio '.$user->id.' '.uniqid()),
        'created_by' => $user->id,
    ]);

    if ($leaseIds->isNotEmpty()) {
        $portfolio->unitLeases()->attach($leaseIds->all());
    }

    $portfolio->assignUser($user);
    $user->forceFill(['active_rental_portfolio_id' => $portfolio->id])->save();

    return $portfolio->fresh(['unitLeases', 'users']);
}

/**
 * Units without a lease ID have no UnitLease row yet, so portfolio membership needs a
 * leased sibling on the same property (sibling access allows editing blank units).
 */
function activateUnitLeaseAccess(User $user, Unit $unit, ?Landlord $landlord = null): void
{
    $user->loadMissing('propertyManager');

    if (filled($unit->unit_custom_id)) {
        activateRentalPortfolioFor($user, [$unit]);

        return;
    }

    $landlordId = $landlord?->id ?? $unit->landlord_id;

    $stub = Unit::factory()->create([
        'property_manager_id' => $unit->property_manager_id,
        'property_id' => $unit->property_id,
        'landlord_id' => $landlordId,
        'unit_address' => 'Portfolio access stub '.$unit->id,
        'unit_custom_id' => '900001',
        'rental_active' => false,
        'month_to_month' => false,
    ]);

    activateRentalPortfolioFor($user, [$stub]);
}
