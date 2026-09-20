<?php

use App\Enums\AppRole;
use App\Enums\UnitConfiguration;
use App\Models\Landlord;
use App\Models\LandlordBankAccount;
use App\Models\Property;
use App\Models\PropertyManager;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\UnitLeaseDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
 * @return array{0: User, 1: PropertyManager, 2: Property, 3: Landlord, 4: Tenant, 5: Unit}
 */
function startNewLeaseContext(): array
{
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    $portfolio = PropertyManager::factory()->for($user)->create();
    $property = Property::factory()->for($portfolio)->create([
        'unit_configuration' => UnitConfiguration::Single,
    ]);
    $landlord = Landlord::factory()->for($portfolio)->create();
    $bankAccount = LandlordBankAccount::factory()->for($landlord)->create();
    $tenant = Tenant::factory()->for($portfolio)->create();
    $unit = Unit::factory()->create([
        'property_manager_id' => $portfolio->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'landlord_bank_account_id' => $bankAccount->id,
        'tenant_id' => $tenant->id,
        'unit_address' => 'Shop A',
        'lease_start_date' => '2025-01-01',
        'lease_end_date' => '2026-06-30',
        'month_to_month' => true,
        'month_to_month_start_date' => '2026-07-01',
        'lease_deactivated' => true,
        'lease_deactivated_on' => '2026-07-15',
        'for_business' => true,
        'business_name' => 'Old Cafe',
        'rental_active' => false,
        'unit_custom_id' => '8',
    ]);

    $user = $user->fresh(['propertyManager', 'roles']);
    activateUnitLeaseAccess($user, $unit, $landlord);

    return [$user, $portfolio, $property, $landlord, $tenant, $unit];
}

test('start new lease clears tenant dates attachments and rental fields', function () {
    Storage::fake('local');
    [$user, $portfolio, $property, $landlord, $tenant, $unit] = startNewLeaseContext();

    UnitLeaseDocument::factory()->for($unit)->create([
        'original_name' => 'old-lease.pdf',
        'path' => 'unit-lease-documents/old-lease.pdf',
        'mime_type' => 'application/pdf',
        'size' => 100,
    ]);
    Storage::disk('local')->put('unit-lease-documents/old-lease.pdf', 'pdf');

    $this->actingAs($user)
        ->get(route('units.edit', $unit))
        ->assertSuccessful()
        ->assertSee('Edit');

    $this->actingAs($user)
        ->post(route('units.start-new-lease', $unit))
        ->assertRedirect(route('units.edit', ['unit' => $unit, 'lease_mode' => 'new']))
        ->assertSessionHas('success');

    $unit->refresh();

    expect($unit->tenant_id)->toBeNull()
        ->and($unit->landlord_bank_account_id)->toBeNull()
        ->and($unit->landlord_id)->toBe($landlord->id)
        ->and($unit->lease_start_date)->toBeNull()
        ->and($unit->lease_end_date)->toBeNull()
        ->and($unit->month_to_month)->toBeFalse()
        ->and($unit->month_to_month_start_date)->toBeNull()
        ->and($unit->lease_deactivated)->toBeFalse()
        ->and($unit->lease_deactivated_on)->toBeNull()
        ->and($unit->for_business)->toBeFalse()
        ->and($unit->business_name)->toBeNull()
        ->and($unit->rental_active)->toBeFalse()
        ->and($unit->unit_custom_id)->toBe('8')
        ->and($unit->leaseDocuments)->toHaveCount(0);

    expect(Storage::disk('local')->exists('unit-lease-documents/old-lease.pdf'))->toBeFalse();
});

test('start new lease is blocked while the lease is still active', function () {
    [$user, $portfolio, $property, $landlord, $tenant] = startNewLeaseContext();

    $unit = Unit::factory()->create([
        'property_manager_id' => $portfolio->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'tenant_id' => $tenant->id,
        'unit_address' => 'Active shop',
        'month_to_month' => true,
        'month_to_month_start_date' => '2026-07-01',
        'rental_active' => true,
        'unit_custom_id' => '1',
    ]);
    activateRentalPortfolioFor($user, [$unit]);

    $this->actingAs($user)
        ->get(route('units.edit', $unit))
        ->assertSuccessful()
        ->assertSee('Edit');

    $this->actingAs($user)
        ->get(route('units.edit', ['unit' => $unit, 'lease_mode' => 'edit']))
        ->assertSuccessful()
        ->assertSee('Deactivate Lease')
        ->assertDontSee('Delete Lease');

    $this->actingAs($user)
        ->post(route('units.start-new-lease', $unit))
        ->assertRedirect(route('units.edit', $unit))
        ->assertSessionHas('error');

    expect($unit->fresh()->tenant_id)->toBe($tenant->id)
        ->and($unit->fresh()->month_to_month)->toBeTrue();
});
