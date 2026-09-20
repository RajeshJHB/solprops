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
 * @return array{0: User, 1: PropertyManager, 2: Property, 3: Landlord, 4: Tenant}
 */
function workflowManager(): array
{
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    $portfolio = PropertyManager::factory()->for($user)->create();
    $property = Property::factory()->for($portfolio)->create([
        'unit_configuration' => UnitConfiguration::Single,
    ]);
    $landlord = Landlord::factory()->for($portfolio)->create();
    $tenant = Tenant::factory()->for($portfolio)->create();

    return [$user->fresh(['propertyManager', 'roles']), $portfolio, $property, $landlord, $tenant];
}

function createWorkflowUnit(User $user, PropertyManager $portfolio, Property $property, Landlord $landlord, Tenant $tenant, array $overrides = []): Unit
{
    $unit = Unit::factory()->create(array_merge([
        'property_manager_id' => $portfolio->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'tenant_id' => $tenant->id,
        'unit_address' => 'A1',
    ], $overrides));

    activateUnitLeaseAccess($user, $unit, $landlord);

    return $unit;
}

test('active lease edit page is read only and blocks new or renew actions', function () {
    Carbon::setTestNow(Carbon::parse('2026-07-15'));

    [$user, $portfolio, $property, $landlord, $tenant] = workflowManager();
    $unit = createWorkflowUnit($user, $portfolio, $property, $landlord, $tenant, [
        'lease_start_date' => '2026-01-01',
        'lease_end_date' => '2026-12-31',
        'rental_active' => true,
        'unit_custom_id' => '1',
    ]);

    $this->actingAs($user)
        ->get(route('units.edit', $unit))
        ->assertSuccessful()
        ->assertSee('Edit')
        ->assertDontSee('Deactivate Lease')
        ->assertDontSee('Delete Lease');

    $this->actingAs($user)
        ->get(route('units.edit', ['unit' => $unit, 'lease_mode' => 'edit']))
        ->assertSuccessful()
        ->assertSee('Deactivate Lease')
        ->assertDontSee('Delete Lease')
        ->assertSee('New Lease')
        ->assertSee('Renew Lease')
        ->assertDontSee('Delete unit');

    $this->actingAs($user)
        ->put(route('units.update', $unit), [
            'property_id' => $property->id,
            'landlord_id' => $landlord->id,
            'tenant_id' => $tenant->id,
            'lease_start_date' => '2026-02-01',
            'lease_end_date' => '2026-12-31',
        ])
        ->assertSessionHasErrors('lease_start_date');

    $this->actingAs($user)
        ->put(route('units.update', $unit), [
            'property_id' => $property->id,
            'landlord_id' => $landlord->id,
            'tenant_id' => $tenant->id,
            'editing' => '1',
            'rental_id_action' => 'keep',
            'lease_start_date' => '2026-02-01',
            'lease_end_date' => '2026-12-31',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($unit->fresh()->lease_start_date?->format('Y-m-d'))->toBe('2026-02-01')
        ->and($unit->fresh()->unit_custom_id)->toBe('1');

    $this->actingAs($user)
        ->post(route('units.start-new-lease', $unit))
        ->assertRedirect(route('units.edit', $unit))
        ->assertSessionHas('error');

    Carbon::setTestNow();
});

test('deactivating a fixed term lease on the end date sets lease ended reason', function () {
    Carbon::setTestNow(Carbon::parse('2026-07-15'));

    [$user, $portfolio, $property, $landlord, $tenant] = workflowManager();
    $unit = createWorkflowUnit($user, $portfolio, $property, $landlord, $tenant, [
        'lease_start_date' => '2026-01-01',
        'lease_end_date' => '2026-12-31',
        'rental_active' => true,
        'unit_custom_id' => '1',
    ]);

    $this->actingAs($user)
        ->post(route('units.deactivate', $unit), [
            'lease_deactivated_on' => '2026-12-31',
            'lease_end_reason' => LeaseEndReason::LeaseEnded->value,
        ])
        ->assertRedirect(route('units.edit', $unit))
        ->assertSessionHas('success');

    $unit->refresh();

    expect($unit->lease_deactivated)->toBeTrue()
        ->and($unit->lease_deactivated_on?->format('Y-m-d'))->toBe('2026-12-31')
        ->and($unit->lease_end_reason)->toBe(LeaseEndReason::LeaseEnded)
        ->and($unit->rental_active)->toBeFalse()
        ->and($unit->unit_custom_id)->toBe('1')
        ->and($unit->canStartOrRenewLease())->toBeTrue();

    $this->actingAs($user)
        ->get(route('units.edit', $unit))
        ->assertSuccessful()
        ->assertSee('Inactive')
        ->assertDontSee('data-status="active"', false)
        ->assertSee('data-lease-deactivated="1"', false)
        ->assertSee('data-status="inactive"', false)
        ->assertSee('Lease status: Inactive')
        ->assertDontSee('Delete Lease')
        ->assertDontSee('Deactivate Lease');

    Carbon::setTestNow();
});

test('deactivating before the lease end date requires premature confirmation', function () {
    Carbon::setTestNow(Carbon::parse('2026-07-15'));

    [$user, $portfolio, $property, $landlord, $tenant] = workflowManager();
    $unit = createWorkflowUnit($user, $portfolio, $property, $landlord, $tenant, [
        'lease_start_date' => '2026-01-01',
        'lease_end_date' => '2026-12-31',
        'rental_active' => true,
        'unit_custom_id' => '1',
    ]);

    $this->actingAs($user)
        ->from(route('units.edit', $unit))
        ->post(route('units.deactivate', $unit), [
            'lease_deactivated_on' => '2026-08-01',
            'lease_end_reason' => LeaseEndReason::PrematureCancellation->value,
        ])
        ->assertRedirect(route('units.edit', $unit))
        ->assertSessionHasErrors('premature_confirmed');

    $this->actingAs($user)
        ->post(route('units.deactivate', $unit), [
            'lease_deactivated_on' => '2026-08-01',
            'lease_end_reason' => LeaseEndReason::PrematureCancellation->value,
            'premature_confirmed' => '1',
        ])
        ->assertRedirect(route('units.edit', $unit));

    expect($unit->fresh()->lease_end_reason)->toBe(LeaseEndReason::PrematureCancellation);

    Carbon::setTestNow();
});

test('deactivating a month to month lease sets month to month ended', function () {
    [$user, $portfolio, $property, $landlord, $tenant] = workflowManager();
    $unit = createWorkflowUnit($user, $portfolio, $property, $landlord, $tenant, [
        'month_to_month' => true,
        'month_to_month_start_date' => '2026-07-01',
        'rental_active' => true,
        'unit_custom_id' => '1',
    ]);

    $this->actingAs($user)
        ->post(route('units.deactivate', $unit), [
            'lease_deactivated_on' => '2026-09-15',
            'lease_end_reason' => LeaseEndReason::MonthToMonthEnded->value,
        ])
        ->assertRedirect(route('units.edit', $unit));

    expect($unit->fresh()->lease_end_reason)->toBe(LeaseEndReason::MonthToMonthEnded)
        ->and($unit->fresh()->month_to_month)->toBeTrue();
});

test('editing a deactivated lease keeps it inactive unless it is renewed or a new lease is started', function () {
    Carbon::setTestNow(Carbon::parse('2026-07-15'));

    [$user, $portfolio, $property, $landlord, $tenant] = workflowManager();
    $unit = createWorkflowUnit($user, $portfolio, $property, $landlord, $tenant, [
        'lease_start_date' => '2026-01-01',
        'lease_end_date' => '2026-12-31',
        'lease_deactivated' => true,
        'lease_deactivated_on' => '2026-07-10',
        'lease_end_reason' => LeaseEndReason::PrematureCancellation,
        'rental_active' => false,
        'unit_custom_id' => '1',
    ]);

    $this->actingAs($user)
        ->put(route('units.update', $unit), [
            'property_id' => $property->id,
            'landlord_id' => $landlord->id,
            'tenant_id' => $tenant->id,
            'editing' => '1',
            'rental_id_action' => 'keep',
            'lease_start_date' => '2026-01-01',
            'lease_end_date' => '2026-12-31',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $unit->refresh();

    expect($unit->lease_deactivated)->toBeTrue()
        ->and($unit->lease_deactivated_on?->format('Y-m-d'))->toBe('2026-07-10')
        ->and($unit->lease_end_reason)->toBe(LeaseEndReason::PrematureCancellation)
        ->and($unit->rental_active)->toBeFalse()
        ->and($unit->currentLeaseStatus())->toBe('inactive')
        ->and($unit->unit_custom_id)->toBe('1');

    Carbon::setTestNow();
});

test('renew lease keeps the tenant and accepts new dates including past dates', function () {
    Carbon::setTestNow(Carbon::parse('2026-08-15'));

    [$user, $portfolio, $property, $landlord, $tenant] = workflowManager();
    $unit = createWorkflowUnit($user, $portfolio, $property, $landlord, $tenant, [
        'lease_start_date' => '2025-01-01',
        'lease_end_date' => '2026-07-31',
        'lease_deactivated' => true,
        'lease_deactivated_on' => '2026-07-31',
        'lease_end_reason' => LeaseEndReason::LeaseEnded,
        'rental_active' => false,
        'unit_custom_id' => null,
    ]);

    $this->actingAs($user)
        ->get(route('units.edit', ['unit' => $unit, 'lease_mode' => 'renew']))
        ->assertSuccessful()
        ->assertSee('Renewing lease');

    $this->actingAs($user)
        ->put(route('units.update', $unit), [
            'property_id' => $property->id,
            'landlord_id' => $landlord->id,
            'tenant_id' => $tenant->id,
            'renewing' => '1',
            'lease_start_date' => '2024-01-01',
            'lease_end_date' => '2024-12-31',
        ])
        ->assertRedirect(route('units.edit', $unit))
        ->assertSessionHasNoErrors();

    $unit->refresh();

    expect($unit->tenant_id)->toBe($tenant->id)
        ->and($unit->lease_start_date?->format('Y-m-d'))->toBe('2024-01-01')
        ->and($unit->lease_end_date?->format('Y-m-d'))->toBe('2024-12-31')
        ->and($unit->lease_deactivated)->toBeFalse()
        ->and($unit->lease_end_reason)->toBeNull()
        ->and($unit->rental_active)->toBeFalse();

    Carbon::setTestNow();
});

test('new lease clears tenant dates and shows an editable save form', function () {
    [$user, $portfolio, $property, $landlord, $tenant] = workflowManager();
    $unit = createWorkflowUnit($user, $portfolio, $property, $landlord, $tenant, [
        'lease_deactivated' => true,
        'lease_deactivated_on' => '2026-07-31',
        'lease_end_reason' => LeaseEndReason::LeaseEnded,
        'lease_start_date' => '2025-01-01',
        'lease_end_date' => '2026-07-31',
        'rental_active' => false,
    ]);

    $this->actingAs($user)
        ->post(route('units.start-new-lease', $unit))
        ->assertRedirect(route('units.edit', ['unit' => $unit, 'lease_mode' => 'new']));

    $unit->refresh();

    expect($unit->tenant_id)->toBeNull()
        ->and($unit->lease_start_date)->toBeNull()
        ->and($unit->lease_end_date)->toBeNull()
        ->and($unit->lease_deactivated)->toBeFalse()
        ->and($unit->lease_end_reason)->toBeNull()
        ->and($unit->isBlankLease())->toBeTrue();

    $this->actingAs($user)
        ->get(route('units.edit', $unit))
        ->assertSuccessful()
        ->assertSee('Edit');

    $this->actingAs($user)
        ->get(route('units.edit', ['unit' => $unit, 'lease_mode' => 'new']))
        ->assertSuccessful()
        ->assertSee('Starting a new lease')
        ->assertSee('Save', false);
});

test('delete lease marks the lease id deleted and cannot be reactivated', function () {
    Carbon::setTestNow(Carbon::parse('2026-07-15'));

    [$user, $portfolio, $property, $landlord, $tenant] = workflowManager();
    $unit = createWorkflowUnit($user, $portfolio, $property, $landlord, $tenant, [
        'lease_start_date' => '2026-01-01',
        'lease_end_date' => '2026-12-31',
        'rental_active' => true,
        'unit_custom_id' => '1',
        'unit_name' => 'Shop A',
    ]);
    $lease = $unit->currentLease();

    $this->actingAs($user)
        ->get(route('units.edit', ['unit' => $unit, 'lease_mode' => 'edit']))
        ->assertSuccessful()
        ->assertSee('Deactivate Lease')
        ->assertDontSee('Delete Lease');

    $this->actingAs($user)
        ->post(route('units.delete-lease', $unit))
        ->assertSessionHasErrors('unit');

    $this->actingAs($user)
        ->post(route('units.deactivate', $unit), [
            'lease_deactivated_on' => '2026-07-15',
            'lease_end_reason' => LeaseEndReason::PrematureCancellation->value,
            'premature_confirmed' => '1',
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($user)
        ->get(route('units.edit', ['unit' => $unit, 'lease_mode' => 'edit']))
        ->assertSuccessful()
        ->assertSee('Delete Lease')
        ->assertSee('Delete this lease? It cannot be reactivated. The lease ID will be marked Deleted.');

    $this->actingAs($user)
        ->post(route('units.delete-lease', $unit))
        ->assertRedirect(route('units.edit', $unit))
        ->assertSessionHas('success');

    $unit->refresh();
    $lease->refresh();

    expect($lease->property_deleted)->toBeTrue()
        ->and($lease->leaseStatusLabel())->toBe('Deleted')
        ->and($lease->unit_id)->toBe($unit->id)
        ->and($lease->property_id)->toBe($property->id)
        ->and($lease->rental_id)->toBe('1')
        ->and($unit->unit_custom_id)->toBeNull()
        ->and($unit->tenant_id)->toBeNull()
        ->and($unit->currentLease())->toBeNull()
        ->and($unit->canDeleteCurrentLease())->toBeFalse();

    $this->actingAs($user)
        ->get(route('units.edit', $unit))
        ->assertSuccessful()
        ->assertSee('Edit')
        ->assertDontSee('Delete Lease')
        ->assertDontSee('Starting a new lease');

    $this->actingAs($user)
        ->get(route('property-details.index'))
        ->assertSuccessful()
        ->assertSee('Shop A')
        ->assertSee('Lease ID 1')
        ->assertSee('Deleted')
        ->assertSee('href="'.route('property-details.rental-ids.edit', $lease).'"', false)
        ->assertSee('href="'.route('units.edit', $unit).'"', false)
        ->assertDontSee('>Edit</a>', false);

    $this->actingAs($user)
        ->get(route('property-details.rental-ids', ['status' => 'deleted_prop']))
        ->assertSuccessful()
        ->assertSee('Deleted')
        ->assertSee('Lease ID 1')
        ->assertSee('Shop A')
        ->assertSee('>Edit</a>', false);

    $this->actingAs($user)
        ->post(route('units.delete-lease', $unit))
        ->assertSessionHasErrors('unit');

    $this->actingAs($user)
        ->put(route('units.update', $unit), [
            'property_id' => $property->id,
            'landlord_id' => $landlord->id,
            'tenant_id' => $tenant->id,
            'editing' => '1',
            'rental_id_action' => 'keep',
            'lease_start_date' => '2026-08-01',
            'lease_end_date' => '2026-12-31',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $unit->refresh();
    $lease->refresh();

    expect($lease->property_deleted)->toBeTrue()
        ->and($lease->unit_id)->toBe($unit->id)
        ->and($lease->property_id)->toBe($property->id)
        ->and($lease->rental_id)->toBe('1')
        ->and($unit->unit_custom_id)->not->toBe('1')
        ->and($unit->unit_custom_id)->not->toBeNull()
        ->and($unit->currentLease()?->id)->not->toBe($lease->id);

    Carbon::setTestNow();
});

test('a deactivated lease can be deleted so it cannot be reactivated', function () {
    Carbon::setTestNow(Carbon::parse('2026-07-15'));

    [$user, $portfolio, $property, $landlord, $tenant] = workflowManager();
    $unit = createWorkflowUnit($user, $portfolio, $property, $landlord, $tenant, [
        'lease_start_date' => '2026-01-01',
        'lease_end_date' => '2026-12-31',
        'lease_deactivated' => true,
        'lease_deactivated_on' => '2026-07-10',
        'lease_end_reason' => LeaseEndReason::PrematureCancellation,
        'rental_active' => false,
        'unit_custom_id' => '4',
    ]);

    $this->actingAs($user)
        ->get(route('units.edit', ['unit' => $unit, 'lease_mode' => 'edit']))
        ->assertSuccessful()
        ->assertSee('Delete Lease')
        ->assertSee('New Lease')
        ->assertSee('Renew Lease')
        ->assertDontSee('Deactivate Lease');

    $this->actingAs($user)
        ->post(route('units.delete-lease', $unit))
        ->assertRedirect(route('units.edit', $unit));

    $deleted = UnitLease::query()->where('rental_id', '4')->first();

    expect($deleted)->not->toBeNull()
        ->and($deleted->property_deleted)->toBeTrue()
        ->and($deleted->leaseStatusLabel())->toBe('Deleted')
        ->and($unit->fresh()->unit_custom_id)->toBeNull();

    Carbon::setTestNow();
});
