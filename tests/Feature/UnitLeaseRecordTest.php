<?php

use App\Enums\AppRole;
use App\Enums\LeaseEndReason;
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
use Illuminate\Support\Carbon;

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
 * @return array{0: User, 1: PropertyManager, 2: Property, 3: Landlord, 4: Tenant, 5: Unit}
 */
function rentalRecordContext(): array
{
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    $portfolio = PropertyManager::factory()->for($user)->create();
    $property = Property::factory()->for($portfolio)->create([
        'unit_configuration' => UnitConfiguration::Single,
        'building_nick_name' => 'Record',
        'building_name' => 'Record House',
    ]);
    $landlord = Landlord::factory()->for($portfolio)->create();
    $tenant = Tenant::factory()->for($portfolio)->create([
        'name' => 'Ivy',
        'surname' => 'Current',
        'company_name' => null,
        'company_registration_number' => null,
        'tax_number' => null,
    ]);
    $unit = Unit::factory()->create([
        'property_manager_id' => $portfolio->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'tenant_id' => $tenant->id,
        'unit_address' => 'Shop 1',
        'unit_name' => 'Record Shop',
        'unit_custom_id' => '1',
        'lease_start_date' => '2026-01-01',
        'lease_end_date' => '2026-12-31',
        'month_to_month' => true,
        'month_to_month_start_date' => '2026-07-01',
        'rental_active' => true,
    ]);
    $user = $user->fresh(['propertyManager', 'roles']);
    activateRentalPortfolioFor($user, [$unit]);

    return [$user, $portfolio, $property, $landlord, $tenant, $unit];
}

test('lease id is a lease link and has no view or edit actions', function () {
    [$user, $portfolio, $property, $landlord, $tenant, $unit] = rentalRecordContext();
    $lease = UnitLease::query()->where('unit_id', $unit->id)->firstOrFail();
    $leaseUrl = route('units.edit', ['unit' => $unit, 'from' => 'rental-ids']);

    $this->actingAs($user)
        ->get(route('property-details.rental-ids'))
        ->assertSuccessful()
        ->assertSee('href="'.$leaseUrl.'"', false)
        ->assertSee('>Lease</a>', false)
        ->assertDontSee('>View</a>', false)
        ->assertDontSee('>Edit</a>', false)
        ->assertDontSee(route('property-details.rental-ids.edit', $lease), false);
});

test('lease from the lease id screen returns to lease id', function () {
    [$user, $portfolio, $property, $landlord, $tenant, $unit] = rentalRecordContext();
    $leaseUrl = route('units.edit', ['unit' => $unit, 'from' => 'rental-ids']);
    $rentalIdsUrl = route('property-details.rental-ids');
    $backToRentalIds = '/href="'.preg_quote($rentalIdsUrl, '/').'"[^>]*>\s*Back\s*<\/a>/s';

    $this->actingAs($user)
        ->get(route('property-details.rental-ids'))
        ->assertSuccessful()
        ->assertSee('href="'.$leaseUrl.'"', false);

    $edit = $this->actingAs($user)
        ->get($leaseUrl)
        ->assertSuccessful();

    expect($edit->getContent())->toMatch($backToRentalIds);

    $this->actingAs($user)
        ->put(route('units.update', $unit), leaseScreenSavePayload($unit, [
            'from' => 'rental-ids',
            'month_to_month' => '1',
            'month_to_month_start_date' => '2026-07-01',
        ]))
        ->assertRedirect($leaseUrl)
        ->assertSessionHasNoErrors();
});

test('the current lease id record can be edited from the lease id screen', function () {
    [$user, $portfolio, $property, $landlord, $tenant, $unit] = rentalRecordContext();
    $lease = UnitLease::query()->where('rental_id', '1')->firstOrFail();
    $otherTenant = Tenant::factory()->for($portfolio)->create([
        'name' => 'Omar',
        'surname' => 'Updated',
        'company_name' => null,
        'company_registration_number' => null,
        'tax_number' => null,
    ]);

    $this->actingAs($user)
        ->get(route('property-details.rental-ids.edit', $lease))
        ->assertSuccessful()
        ->assertSee('Lease ID 1')
        ->assertSee('Save')
        ->assertDontSee('New Lease')
        ->assertDontSee('Deactivate Lease')
        ->assertDontSee('Delete Lease');

    $this->actingAs($user)
        ->put(route('property-details.rental-ids.update', $lease), [
            'landlord_id' => $landlord->id,
            'tenant_id' => $otherTenant->id,
            'editing' => '1',
            'lease_start_date' => '2026-02-01',
            'lease_end_date' => '2026-12-31',
            'month_to_month' => '0',
            'lease_deactivated' => '0',
        ])
        ->assertRedirect(route('property-details.rental-ids'))
        ->assertSessionHasNoErrors();

    expect($unit->fresh()->tenant_id)->toBe($otherTenant->id)
        ->and($unit->fresh()->lease_start_date?->format('Y-m-d'))->toBe('2026-02-01')
        ->and($unit->fresh()->unit_custom_id)->toBe('1');

    expect($lease->fresh()->tenant_id)->toBe($otherTenant->id)
        ->and($lease->fresh()->lease_start_date?->format('Y-m-d'))->toBe('2026-02-01');
});

test('editing a previous lease id does not change the current unit lease', function () {
    [$user, $portfolio, $property, $landlord, $tenant, $unit] = rentalRecordContext();
    $portfolio->update(['rental_id_sequence' => 1]);

    $this->actingAs($user)
        ->post(route('units.deactivate', $unit), [
            'lease_deactivated_on' => '2026-07-10',
            'lease_end_reason' => LeaseEndReason::MonthToMonthEnded->value,
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($user)
        ->put(route('units.update', $unit), [
            'property_id' => $property->id,
            'landlord_id' => $landlord->id,
            'tenant_id' => $tenant->id,
            'renewing' => '1',
            'lease_start_date' => '2026-08-01',
            'lease_end_date' => '2026-12-31',
        ])
        ->assertSessionHasNoErrors();

    $unit->refresh();
    expect($unit->unit_custom_id)->toBe('2');

    $previous = UnitLease::query()->where('rental_id', '1')->firstOrFail();
    $otherTenant = Tenant::factory()->for($portfolio)->create([
        'name' => 'Nora',
        'surname' => 'Historic',
        'company_name' => null,
        'company_registration_number' => null,
        'tax_number' => null,
    ]);

    $this->actingAs($user)
        ->get(route('property-details.rental-ids.edit', $previous))
        ->assertSuccessful()
        ->assertSee('Lease ID 1')
        ->assertSee('without changing the unit');

    $this->actingAs($user)
        ->put(route('property-details.rental-ids.update', $previous), [
            'landlord_id' => $landlord->id,
            'tenant_id' => $otherTenant->id,
            'editing' => '1',
            'lease_start_date' => '2026-01-01',
            'lease_end_date' => '2026-06-30',
            'lease_deactivated' => '1',
            'lease_deactivated_on' => '2026-06-30',
            'lease_end_reason' => LeaseEndReason::LeaseEnded->value,
        ])
        ->assertRedirect(route('property-details.rental-ids'))
        ->assertSessionHasNoErrors();

    expect($unit->fresh()->unit_custom_id)->toBe('2')
        ->and($unit->fresh()->tenant_id)->toBe($tenant->id)
        ->and($unit->fresh()->lease_start_date?->format('Y-m-d'))->toBe('2026-08-01');

    expect($previous->fresh()->tenant_id)->toBe($otherTenant->id)
        ->and($previous->fresh()->lease_end_date?->format('Y-m-d'))->toBe('2026-06-30')
        ->and($previous->fresh()->lease_deactivated)->toBeTrue();
});

test('opening a previous lease id from the list shows that id not the current unit lease', function () {
    [$user, $portfolio, $property, $landlord, $tenant, $unit] = rentalRecordContext();
    $portfolio->update(['rental_id_sequence' => 1]);

    $this->actingAs($user)
        ->post(route('units.deactivate', $unit), [
            'lease_deactivated_on' => '2026-07-10',
            'lease_end_reason' => LeaseEndReason::MonthToMonthEnded->value,
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($user)
        ->put(route('units.update', $unit), [
            'property_id' => $property->id,
            'landlord_id' => $landlord->id,
            'tenant_id' => $tenant->id,
            'renewing' => '1',
            'lease_start_date' => '2026-08-01',
            'lease_end_date' => '2026-12-31',
        ])
        ->assertSessionHasNoErrors();

    $unit->refresh();
    $previous = UnitLease::query()->where('rental_id', '1')->firstOrFail();
    $previousUrl = route('property-details.rental-ids.edit', $previous);
    $currentUrl = route('units.edit', ['unit' => $unit, 'from' => 'rental-ids']);

    $this->actingAs($user)
        ->get(route('property-details.rental-ids', ['status' => 'inactive']))
        ->assertSuccessful()
        ->assertSee('href="'.$previousUrl.'"', false)
        ->assertDontSee('href="'.$currentUrl.'"', false);

    $this->actingAs($user)
        ->get($previousUrl)
        ->assertSuccessful()
        ->assertSee('Lease ID 1')
        ->assertSee('Existing Active Lease ID')
        ->assertSee('Lease ID 2')
        ->assertSee('without changing the unit');
});

test('an inactive lease id cannot become active when the property already has an active lease', function () {
    Carbon::setTestNow(Carbon::parse('2026-07-15'));

    [$user, $portfolio, $property, $landlord, $tenant, $unit] = rentalRecordContext();
    $portfolio->update(['rental_id_sequence' => 1]);

    $this->actingAs($user)
        ->post(route('units.deactivate', $unit), [
            'lease_deactivated_on' => '2026-07-10',
            'lease_end_reason' => LeaseEndReason::MonthToMonthEnded->value,
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($user)
        ->put(route('units.update', $unit), [
            'property_id' => $property->id,
            'landlord_id' => $landlord->id,
            'tenant_id' => $tenant->id,
            'renewing' => '1',
            'lease_start_date' => '2026-08-01',
            'lease_end_date' => '2026-12-31',
        ])
        ->assertSessionHasNoErrors();

    $unit->refresh();
    $previous = UnitLease::query()->where('rental_id', '1')->firstOrFail();

    $this->actingAs($user)
        ->get(route('property-details.rental-ids.edit', $previous))
        ->assertSuccessful()
        ->assertSee('Existing Active Lease ID')
        ->assertSee('Lease ID 2');

    $this->actingAs($user)
        ->put(route('property-details.rental-ids.update', $previous), [
            'landlord_id' => $landlord->id,
            'tenant_id' => $tenant->id,
            'editing' => '1',
            'lease_start_date' => '2026-01-01',
            'lease_end_date' => '2026-12-31',
            'month_to_month' => '0',
            'lease_deactivated' => '0',
        ])
        ->assertSessionHasErrors('lease_start_date');

    expect($previous->fresh()->lease_deactivated)->toBeTrue()
        ->and($unit->fresh()->unit_custom_id)->toBe('2');

    Carbon::setTestNow();
});

test('a deleted lease can be edited only to start a new lease with a new lease id', function () {
    Carbon::setTestNow(Carbon::parse('2026-07-15'));

    [$user, $portfolio, $property, $landlord, $tenant, $unit] = rentalRecordContext();
    $lease = UnitLease::query()->where('rental_id', '1')->firstOrFail();

    $this->actingAs($user)
        ->post(route('units.deactivate', $unit), [
            'lease_deactivated_on' => '2026-07-10',
            'lease_end_reason' => LeaseEndReason::MonthToMonthEnded->value,
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($user)
        ->post(route('units.delete-lease', $unit))
        ->assertSessionHasNoErrors();

    $this->actingAs($user)
        ->get(route('property-details.rental-ids.edit', $lease))
        ->assertSuccessful()
        ->assertSee('Lease ID 1')
        ->assertSee('Deleted')
        ->assertSee('lease_mode=edit', false)
        ->assertSee('Edit')
        ->assertDontSee('New Lease')
        ->assertDontSee('>Save</')
        ->assertDontSee('Renew Lease')
        ->assertDontSee('Deactivate Lease');

    $this->actingAs($user)
        ->get(route('property-details.rental-ids.edit', ['unitLease' => $lease, 'lease_mode' => 'edit']))
        ->assertSuccessful()
        ->assertSee('New Lease')
        ->assertSee('Start a new lease to issue a new lease ID')
        ->assertDontSee('>Save</')
        ->assertDontSee('Renew Lease')
        ->assertDontSee('Deactivate Lease')
        ->assertDontSee('Delete Lease');

    $this->actingAs($user)
        ->put(route('property-details.rental-ids.update', $lease), [
            'landlord_id' => $landlord->id,
            'tenant_id' => $tenant->id,
            'editing' => '1',
            'lease_start_date' => '2026-08-01',
            'lease_end_date' => '2026-12-31',
        ])
        ->assertRedirect(route('property-details.rental-ids', ['status' => 'deleted_prop']))
        ->assertSessionHas('error');

    $this->actingAs($user)
        ->post(route('units.start-new-lease', $unit), [
            'from' => 'rental-ids',
            'new_rental_id' => '1',
        ])
        ->assertRedirect(route('units.edit', ['unit' => $unit, 'lease_mode' => 'new', 'from' => 'rental-ids']))
        ->assertSessionHas('success');

    expect($unit->fresh()->unit_custom_id)->toBeNull()
        ->and($unit->fresh()->tenant_id)->toBeNull()
        ->and($lease->fresh()->property_deleted)->toBeTrue()
        ->and($lease->fresh()->rental_id)->toBe('1');

    $this->actingAs($user)
        ->put(route('units.update', $unit), [
            'property_id' => $property->id,
            'landlord_id' => $landlord->id,
            'tenant_id' => $tenant->id,
            'editing' => '1',
            'from' => 'rental-ids',
            'lease_start_date' => '2026-08-01',
            'lease_end_date' => '2026-12-31',
        ])
        ->assertSessionHasNoErrors();

    $unit->refresh();
    $lease->refresh();

    expect($lease->property_deleted)->toBeTrue()
        ->and($lease->rental_id)->toBe('1')
        ->and($unit->unit_custom_id)->not->toBe('1')
        ->and($unit->unit_custom_id)->not->toBeNull()
        ->and($unit->currentLease()?->id)->not->toBe($lease->id);

    $this->actingAs($user)
        ->get(route('property-details.rental-ids.edit', $lease))
        ->assertSuccessful()
        ->assertSee('Existing Active Lease ID')
        ->assertSee('Lease ID '.$unit->unit_custom_id)
        ->assertDontSee('New Lease');

    Carbon::setTestNow();
});
