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
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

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
function leaseManager(): array
{
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    $portfolio = PropertyManager::factory()->for($user)->create();
    $property = Property::factory()->for($portfolio)->create([
        'unit_configuration' => UnitConfiguration::Single,
    ]);
    $landlord = Landlord::factory()->for($portfolio)->create();
    $tenant = Tenant::factory()->for($portfolio)->create([
        'company_name' => null,
        'company_registration_number' => null,
        'tax_number' => null,
    ]);

    return [$user->fresh(['propertyManager', 'roles']), $portfolio, $property, $landlord, $tenant];
}

function createLeaseUnit(User $user, PropertyManager $portfolio, Property $property, Landlord $landlord, Tenant $tenant, array $overrides = []): Unit
{
    $unit = Unit::factory()->create(array_merge([
        'property_manager_id' => $portfolio->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'tenant_id' => $tenant->id,
        'unit_address' => 'Shop A',
        'rental_active' => false,
        'month_to_month' => false,
        'unit_custom_id' => null,
    ], $overrides));

    activateUnitLeaseAccess($user, $unit, $landlord);

    return $unit;
}

test('month to month lease marks the unit active and stores lease documents', function () {
    Storage::fake('local');
    [$user, $portfolio, $property, $landlord, $tenant] = leaseManager();
    $unit = createLeaseUnit($user, $portfolio, $property, $landlord, $tenant, [
        'unit_address' => 'Unit 1',
    ]);

    $fileA = UploadedFile::fake()->create('lease.pdf', 120, 'application/pdf');
    $fileB = UploadedFile::fake()->image('scan.jpg');

    $this->actingAs($user)
        ->put(route('units.update', $unit), [
            'property_id' => $property->id,
            'landlord_id' => $landlord->id,
            'tenant_id' => $tenant->id,
            'month_to_month' => '1',
            'month_to_month_start_date' => '2026-07-01',
            'lease_documents' => [$fileA, $fileB],
        ])
        ->assertRedirect();

    $unit->refresh();

    expect($unit->rental_active)->toBeTrue()
        ->and($unit->month_to_month)->toBeTrue()
        ->and($unit->month_to_month_start_date?->format('Y-m-d'))->toBe('2026-07-01')
        ->and($unit->lease_start_date)->toBeNull()
        ->and($unit->lease_end_date)->toBeNull()
        ->and($unit->leaseDocuments)->toHaveCount(2)
        ->and($unit->unit_custom_id)->toBe('1')
        ->and($unit->rentalIdLabel())->toBe('Lease ID 1');
});

test('fixed term lease is active only when today is within the dates', function () {
    Carbon::setTestNow(Carbon::parse('2026-07-15'));

    [$user, $portfolio, $property, $landlord, $tenant] = leaseManager();
    $unit = createLeaseUnit($user, $portfolio, $property, $landlord, $tenant);

    $this->actingAs($user)
        ->put(route('units.update', $unit), [
            'property_id' => $property->id,
            'landlord_id' => $landlord->id,
            'tenant_id' => $tenant->id,
            'lease_start_date' => '2026-07-01',
            'lease_end_date' => '2026-07-31',
        ])
        ->assertRedirect();

    expect($unit->fresh()->rental_active)->toBeTrue()
        ->and($unit->fresh()->unit_custom_id)->toBe('1');

    Carbon::setTestNow(Carbon::parse('2026-08-15'));

    $this->actingAs($user)
        ->put(route('units.update', $unit), [
            'property_id' => $property->id,
            'landlord_id' => $landlord->id,
            'tenant_id' => $tenant->id,
            'lease_start_date' => '2026-07-01',
            'lease_end_date' => '2026-07-31',
        ])
        ->assertRedirect();

    expect($unit->fresh()->rental_active)->toBeFalse()
        ->and($unit->fresh()->unit_custom_id)->toBe('1');

    Carbon::setTestNow();
});

test('active lease requires tenant and billing ref', function () {
    [$user, $portfolio, $property, $landlord] = leaseManager();

    $this->actingAs($user)
        ->from(route('units.create', ['property_id' => $property->id]))
        ->post(route('units.store'), [
            'property_id' => $property->id,
            'landlord_id' => $landlord->id,
            'month_to_month' => '1',
            'month_to_month_start_date' => '2026-07-01',
        ])
        ->assertRedirect(route('units.create', ['property_id' => $property->id]))
        ->assertSessionHasErrors(['tenant_id', 'unit_address']);
});

test('expired fixed term can continue on a separate month to month start date', function () {
    Carbon::setTestNow(Carbon::parse('2026-08-15'));

    [$user, $portfolio, $property, $landlord, $tenant] = leaseManager();

    $unit = createLeaseUnit($user, $portfolio, $property, $landlord, $tenant, [
        'lease_start_date' => '2025-01-01',
        'lease_end_date' => '2026-07-31',
        'month_to_month' => false,
        'rental_active' => false,
    ]);

    $this->actingAs($user)
        ->put(route('units.update', $unit), [
            'property_id' => $property->id,
            'landlord_id' => $landlord->id,
            'tenant_id' => $tenant->id,
            'lease_start_date' => '2025-01-01',
            'lease_end_date' => '2026-07-31',
            'month_to_month' => '1',
            'month_to_month_start_date' => '2026-08-01',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $unit->refresh();

    expect($unit->month_to_month)->toBeTrue()
        ->and($unit->lease_start_date?->format('Y-m-d'))->toBe('2025-01-01')
        ->and($unit->lease_end_date?->format('Y-m-d'))->toBe('2026-07-31')
        ->and($unit->month_to_month_start_date?->format('Y-m-d'))->toBe('2026-08-01')
        ->and($unit->rental_active)->toBeTrue()
        ->and($unit->currentLeaseStatus())->toBe('active');

    Carbon::setTestNow();
});

test('month to month alone can activate without fixed term dates', function () {
    [$user, $portfolio, $property, $landlord, $tenant] = leaseManager();

    $unit = createLeaseUnit($user, $portfolio, $property, $landlord, $tenant, [
        'lease_start_date' => null,
        'lease_end_date' => null,
        'month_to_month' => false,
        'rental_active' => false,
    ]);

    $this->actingAs($user)
        ->put(route('units.update', $unit), [
            'property_id' => $property->id,
            'landlord_id' => $landlord->id,
            'tenant_id' => $tenant->id,
            'lease_start_date' => '',
            'lease_end_date' => '',
            'month_to_month' => '1',
            'month_to_month_start_date' => '2026-07-01',
        ])
        ->assertRedirect();

    expect($unit->fresh()->month_to_month)->toBeTrue()
        ->and($unit->fresh()->month_to_month_start_date?->format('Y-m-d'))->toBe('2026-07-01')
        ->and($unit->fresh()->rental_active)->toBeTrue()
        ->and($unit->fresh()->currentLeaseStatus())->toBe('active');
});

test('expired leases are labelled expired and inactive', function () {
    Carbon::setTestNow(Carbon::parse('2026-08-15'));

    expect(Unit::leaseStatus(false, '2026-01-01', '2026-07-31'))->toBe('expired')
        ->and(Unit::isLeaseActive(false, '2026-01-01', '2026-07-31'))->toBeFalse();

    Carbon::setTestNow();
});

test('month to month with a future start date is active for billing visibility', function () {
    Carbon::setTestNow(Carbon::parse('2026-07-15'));

    expect(Unit::leaseStatus(true, null, null, monthToMonthStartDate: '2026-08-01'))->toBe('active')
        ->and(Unit::isLeaseActive(true, null, null, monthToMonthStartDate: '2026-08-01'))->toBeTrue()
        ->and(Unit::leaseStatus(true, null, null, monthToMonthStartDate: '2026-07-01'))->toBe('active')
        ->and(Unit::isLeaseActive(true, null, null, monthToMonthStartDate: '2026-07-01'))->toBeTrue()
        ->and(Unit::leaseStatus(true, null, null))->toBe('inactive');

    Carbon::setTestNow();
});

test('fixed term leases with a future start date are active for billing visibility', function () {
    Carbon::setTestNow(Carbon::parse('2026-07-15'));

    expect(Unit::leaseStatus(false, '2026-08-01', '2026-12-31'))->toBe('active')
        ->and(Unit::isLeaseActive(false, '2026-08-01', '2026-12-31'))->toBeTrue();

    Carbon::setTestNow();
});

test('deactivating a lease forces inactive status without clearing month to month', function () {
    Carbon::setTestNow(Carbon::parse('2026-07-15'));

    [$user, $portfolio, $property, $landlord, $tenant] = leaseManager();

    $unit = createLeaseUnit($user, $portfolio, $property, $landlord, $tenant, [
        'lease_start_date' => '2026-07-01',
        'lease_end_date' => '2026-12-31',
        'month_to_month' => true,
        'month_to_month_start_date' => '2026-07-01',
        'rental_active' => true,
        'unit_custom_id' => '1',
    ]);
    $portfolio->update(['rental_id_sequence' => 1]);

    $this->actingAs($user)
        ->post(route('units.deactivate', $unit), [
            'lease_deactivated_on' => '2026-07-10',
            'lease_end_reason' => LeaseEndReason::MonthToMonthEnded->value,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $unit->refresh();

    expect($unit->lease_deactivated)->toBeTrue()
        ->and($unit->lease_deactivated_on?->format('Y-m-d'))->toBe('2026-07-10')
        ->and($unit->month_to_month)->toBeTrue()
        ->and($unit->month_to_month_start_date?->format('Y-m-d'))->toBe('2026-07-01')
        ->and($unit->rental_active)->toBeFalse()
        ->and($unit->currentLeaseStatus())->toBe('inactive')
        ->and($unit->unit_custom_id)->toBe('1');

    Carbon::setTestNow();
});

test('deactivation requires a deactivation date', function () {
    [$user, $portfolio, $property, $landlord, $tenant] = leaseManager();

    $unit = createLeaseUnit($user, $portfolio, $property, $landlord, $tenant, [
        'month_to_month' => true,
        'month_to_month_start_date' => '2026-07-01',
        'rental_active' => true,
        'unit_custom_id' => '1',
    ]);

    $this->actingAs($user)
        ->from(route('units.edit', $unit))
        ->post(route('units.deactivate', $unit), [
            'lease_deactivated_on' => '',
            'lease_end_reason' => LeaseEndReason::MonthToMonthEnded->value,
        ])
        ->assertRedirect(route('units.edit', $unit))
        ->assertSessionHasErrors('lease_deactivated_on');
});

test('renewing a deactivated lease restores date based lease status', function () {
    Carbon::setTestNow(Carbon::parse('2026-07-15'));

    [$user, $portfolio, $property, $landlord, $tenant] = leaseManager();

    $unit = createLeaseUnit($user, $portfolio, $property, $landlord, $tenant, [
        'lease_start_date' => '2026-07-01',
        'lease_end_date' => '2026-12-31',
        'month_to_month' => false,
        'lease_deactivated' => true,
        'lease_deactivated_on' => '2026-07-10',
        'lease_end_reason' => LeaseEndReason::PrematureCancellation,
        'rental_active' => false,
        'unit_custom_id' => null,
    ]);

    $this->actingAs($user)
        ->put(route('units.update', $unit), [
            'property_id' => $property->id,
            'landlord_id' => $landlord->id,
            'tenant_id' => $tenant->id,
            'renewing' => '1',
            'lease_start_date' => '2026-07-01',
            'lease_end_date' => '2026-12-31',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $unit->refresh();

    expect($unit->lease_deactivated)->toBeFalse()
        ->and($unit->lease_deactivated_on)->toBeNull()
        ->and($unit->lease_end_reason)->toBeNull()
        ->and($unit->rental_active)->toBeTrue()
        ->and($unit->currentLeaseStatus())->toBe('active')
        ->and($unit->unit_custom_id)->toBe('1')
        ->and($unit->rentalIdLabel())->toBe('Lease ID 1');

    Carbon::setTestNow();
});

test('a business lease stores the business name next to the tenant', function () {
    [$user, $portfolio, $property, $landlord, $tenant] = leaseManager();
    $unit = createLeaseUnit($user, $portfolio, $property, $landlord, $tenant);

    $this->actingAs($user)
        ->get(route('units.edit', ['unit' => $unit, 'lease_mode' => 'edit']))
        ->assertSuccessful()
        ->assertSee('For a business')
        ->assertSee('Business name');

    $this->actingAs($user)
        ->put(route('units.update', $unit), [
            'property_id' => $property->id,
            'landlord_id' => $landlord->id,
            'tenant_id' => $tenant->id,
            'editing' => '1',
            'for_business' => '1',
            'business_name' => 'River Cafe',
            'lease_start_date' => '2026-01-01',
            'lease_end_date' => '2026-12-31',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $unit->refresh();

    expect($unit->for_business)->toBeTrue()
        ->and($unit->business_name)->toBe('River Cafe')
        ->and($unit->occupantLabel())->toBe('River Cafe · '.$tenant->displayName());

    expect($unit->currentLease()?->for_business)->toBeTrue()
        ->and($unit->currentLease()?->business_name)->toBe('River Cafe')
        ->and($unit->currentLease()?->invoiceAddressee())->toMatchArray([
            'name' => 'River Cafe',
            'person_name' => $tenant->displayName(),
        ]);
});

test('a company tenant is not split below the business name', function () {
    [$user, $portfolio, $property, $landlord] = leaseManager();
    $tenant = Tenant::factory()->for($portfolio)->create([
        'name' => 'Ivy',
        'surname' => 'Invoice',
        'company_name' => 'Harbour Stores Pty',
        'company_registration_number' => '2020/111',
        'tax_number' => null,
    ]);
    $unit = createLeaseUnit($user, $portfolio, $property, $landlord, $tenant, [
        'unit_custom_id' => '32',
        'lease_start_date' => '2026-01-01',
        'lease_end_date' => '2026-12-31',
        'for_business' => true,
        'business_name' => 'Harbour Stores Pty',
    ]);
    $lease = $unit->currentLease()?->load('tenant');

    expect($lease?->invoiceAddressee())->toMatchArray([
        'name' => 'Harbour Stores Pty',
        'person_name' => null,
    ])
        ->and($lease?->occupantLabel())->toBe('Harbour Stores Pty');
});

test('a business lease requires a business name', function () {
    [$user, $portfolio, $property, $landlord, $tenant] = leaseManager();
    $unit = createLeaseUnit($user, $portfolio, $property, $landlord, $tenant);

    $this->actingAs($user)
        ->from(route('units.edit', $unit))
        ->put(route('units.update', $unit), [
            'property_id' => $property->id,
            'landlord_id' => $landlord->id,
            'tenant_id' => $tenant->id,
            'editing' => '1',
            'for_business' => '1',
            'business_name' => '',
        ])
        ->assertRedirect(route('units.edit', $unit))
        ->assertSessionHasErrors('business_name');
});

test('unchecking for a business clears the business name', function () {
    [$user, $portfolio, $property, $landlord, $tenant] = leaseManager();
    $unit = createLeaseUnit($user, $portfolio, $property, $landlord, $tenant, [
        'for_business' => true,
        'business_name' => 'Old Shop',
    ]);

    $this->actingAs($user)
        ->put(route('units.update', $unit), [
            'property_id' => $property->id,
            'landlord_id' => $landlord->id,
            'tenant_id' => $tenant->id,
            'editing' => '1',
            'for_business' => '0',
            'business_name' => 'Old Shop',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($unit->fresh()->for_business)->toBeFalse()
        ->and($unit->fresh()->business_name)->toBeNull();
});

test('month to month requires its own start date', function () {
    [$user, $portfolio, $property, $landlord, $tenant] = leaseManager();
    $unit = createLeaseUnit($user, $portfolio, $property, $landlord, $tenant);

    $this->actingAs($user)
        ->from(route('units.edit', $unit))
        ->put(route('units.update', $unit), [
            'property_id' => $property->id,
            'landlord_id' => $landlord->id,
            'tenant_id' => $tenant->id,
            'month_to_month' => '1',
            'month_to_month_start_date' => '',
            'lease_start_date' => '2026-07-01',
            'lease_end_date' => '2026-12-31',
        ])
        ->assertRedirect(route('units.edit', $unit))
        ->assertSessionHasErrors('month_to_month_start_date');
});

test('lease page renders when the unit has no landlord', function () {
    [$user, $portfolio, $property, $landlord] = leaseManager();
    $unit = Unit::factory()->create([
        'property_manager_id' => $portfolio->id,
        'property_id' => $property->id,
        'landlord_id' => null,
        'tenant_id' => null,
        'unit_name' => 'SU_NN',
        'unit_address' => 'Unit 447',
        'unit_custom_id' => null,
    ]);
    activateUnitLeaseAccess($user, $unit, $landlord);

    $this->actingAs($user)
        ->get(route('units.edit', $unit))
        ->assertSuccessful()
        ->assertSee('SU_NN')
        ->assertSee('Vacant');
});
