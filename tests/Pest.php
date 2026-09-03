<?php

use App\Models\Landlord;
use App\Models\RentalPortfolio;
use App\Models\Unit;
use App\Models\UnitLease;
use App\Models\User;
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
 * Units without a rental ID have no UnitLease row yet, so portfolio membership needs a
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
