<?php

use App\Enums\AppRole;
use App\Enums\JournalKind;
use App\Enums\UtilityBilling;
use App\Models\Invoice;
use App\Models\JournalType;
use App\Models\Role;
use App\Models\User;
use App\Models\UtilityTariffBand;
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

test('utility profiles list configure utilities per named profile', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '6', 'Maple');
    activateRentalPortfolioFor($user, [$lease]);
    $profile = invoiceUtilityProfileFor($user);

    $this->actingAs($user)
        ->get(route('utility-profiles.show', $profile))
        ->assertSuccessful()
        ->assertSee('Capetown 2025')
        ->assertSee('Configure')
        ->assertSee('Delete');

    $this->actingAs($user)
        ->get(route('debit-types.index'))
        ->assertSuccessful()
        ->assertDontSee('Configure');
});

test('a property manager can save any number of utility bands', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '7', 'Poplar');
    activateRentalPortfolioFor($user, [$lease]);

    $this->actingAs($user)->get(route('utility-profiles.show', $lease->utilityProfile));

    $electricity = JournalType::query()
        ->where('utility_profile_id', $lease->utility_profile_id)
        ->where('slug', 'electricity')
        ->firstOrFail();

    $this->actingAs($user)
        ->get(route('journal-types.configure', $electricity))
        ->assertSuccessful()
        ->assertSee('Configure Electricity')
        ->assertSee('Add band')
        ->assertSee('Tax rate')
        ->assertSee('Include tax in the calculated total')
        ->assertSee('Up to (kWh)');

    $this->actingAs($user)
        ->put(route('journal-types.tariff.update', $electricity), [
            'tax_rate' => '1.15',
            'include_tax' => '1',
            'bands' => [
                ['units' => '500', 'cost_per_unit' => '2.3187', 'factor' => '1'],
                ['units' => '1000', 'cost_per_unit' => '2.6611', 'factor' => '1'],
                ['units' => '2000', 'cost_per_unit' => '2.8574', 'factor' => '1'],
                ['units' => '', 'cost_per_unit' => '3.1234', 'factor' => '1'],
            ],
        ])
        ->assertRedirect(route('utility-profiles.show', $lease->utilityProfile));

    $electricity->refresh()->load('tariffBands');

    expect((float) $electricity->calculation_factor)->toBe(1.15)
        ->and($electricity->include_tax)->toBeTrue()
        ->and($electricity->tariffBands)->toHaveCount(4)
        ->and($electricity->tariffBands[3]->units)->toBeNull()
        ->and($electricity->calculateAmount(100))->toBe(266.65);
});

test('calculated utility excludes tax when include tax is not selected', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '13', 'Ash');
    activateRentalPortfolioFor($user, [$lease]);

    $this->actingAs($user)->get(route('utility-profiles.show', $lease->utilityProfile));

    $electricity = JournalType::query()
        ->where('utility_profile_id', $lease->utility_profile_id)
        ->where('slug', 'electricity')
        ->firstOrFail();

    $this->actingAs($user)
        ->put(route('journal-types.tariff.update', $electricity), [
            'tax_rate' => '1.15',
            'include_tax' => '0',
            'bands' => [
                ['units' => '500', 'cost_per_unit' => '2.3187', 'factor' => '1'],
            ],
        ])
        ->assertRedirect(route('utility-profiles.show', $lease->utilityProfile));

    expect($electricity->fresh()->include_tax)->toBeFalse()
        ->and($electricity->fresh()->calculateAmount(100))->toBe(231.87);
});

test('electricity blocks billed to the top of each kwh range', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '14', 'Alder');
    activateRentalPortfolioFor($user, [$lease]);

    $this->actingAs($user)->get(route('utility-profiles.show', $lease->utilityProfile));

    $electricity = JournalType::query()
        ->where('utility_profile_id', $lease->utility_profile_id)
        ->where('slug', 'electricity')
        ->firstOrFail();

    $this->actingAs($user)
        ->put(route('journal-types.tariff.update', $electricity), [
            'tax_rate' => '1',
            'include_tax' => '0',
            'bands' => [
                ['units' => '500', 'cost_per_unit' => '288,27', 'factor' => '0,01'],
                ['units' => '1000', 'cost_per_unit' => '330,82', 'factor' => '0,01'],
                ['units' => '2000', 'cost_per_unit' => '355,23', 'factor' => '0,01'],
                ['units' => '3000', 'cost_per_unit' => '374,79', 'factor' => '0,01'],
                ['units' => '', 'cost_per_unit' => '393,19', 'factor' => '0,01'],
            ],
        ])
        ->assertRedirect(route('utility-profiles.show', $lease->utilityProfile));

    expect($electricity->fresh()->calculateAmount(1200))->toBe(3805.91);
});

test('debit types cannot be configured as a utility tariff', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '11', 'Birch');
    activateRentalPortfolioFor($user, [$lease]);

    $this->actingAs($user)->get(route('debit-types.index'));

    $rent = JournalType::query()->where('slug', 'rent')->firstOrFail();

    $this->actingAs($user)
        ->get(route('journal-types.configure', $rent))
        ->assertNotFound();
});

test('utility types sit under rental portfolios in the user menu for property managers', function () {
    $user = invoiceManager();

    $html = $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertSuccessful()
        ->assertSee('Finance')
        ->assertSee('SetUp')
        ->assertSeeInOrder([
            'SetUp',
            'Finance',
            'Debit types',
            'Credit types',
            'Banks',
            'Properties',
            'Managers',
            'Landlords',
            'Tenants',
            'Rental portfolios',
            'Utility profiles',
        ])
        ->getContent();

    expect(strpos($html, 'Utility profiles'))->toBeGreaterThan(strpos($html, 'Rental portfolios'))
        ->and(strpos($html, 'Rental portfolios'))->toBeGreaterThan(strpos($html, 'Credit types'));
});

test('utility types sit under rental portfolios in the user menu for role managers', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::RoleManager->value)->first());

    $html = $this->actingAs($user->fresh(['roles']))
        ->get(route('dashboard'))
        ->assertSuccessful()
        ->assertSee('SetUp')
        ->assertSeeInOrder([
            'SetUp',
            'Finance',
            'Debit types',
            'Credit types',
            'Banks',
            'Properties',
            'Managers',
            'Landlords',
            'Tenants',
            'Rental portfolios',
            'Utility profiles',
        ])
        ->getContent();

    expect(strpos($html, 'Utility profiles'))->toBeGreaterThan(strpos($html, 'Rental portfolios'));
});

test('landlords cannot configure utility types', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::Landlord->value)->first());

    $this->actingAs($user->fresh(['roles']))
        ->get(route('dashboard'))
        ->assertSuccessful()
        ->assertDontSee('SetUp')
        ->assertDontSee('Utility profiles')
        ->assertDontSee(route('utility-profiles.index'), false);

    $this->actingAs($user->fresh(['roles']))
        ->get(route('utility-profiles.index'))
        ->assertForbidden();
});

test('tenants cannot configure utility types', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::Tenant->value)->first());

    $this->actingAs($user->fresh(['roles']))
        ->get(route('dashboard'))
        ->assertSuccessful()
        ->assertDontSee('SetUp')
        ->assertDontSee('Utility profiles')
        ->assertDontSee(route('utility-profiles.index'), false);

    $this->actingAs($user->fresh(['roles']))
        ->get(route('utility-profiles.index'))
        ->assertForbidden();
});

test('a role manager can open utility type configuration', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::RoleManager->value)->first());

    $this->actingAs($user->fresh(['roles']))
        ->get(route('utility-profiles.index'))
        ->assertSuccessful()
        ->assertSee('Utility profiles');
});

test('configured utility bands fill the invoice calculated amount from usage', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '12', 'Elm');
    activateRentalPortfolioFor($user, [$lease]);

    $this->actingAs($user)->get(route('invoices.create', ['unit_lease_id' => $lease->id]));

    $electricity = JournalType::query()
        ->where('utility_profile_id', $lease->utility_profile_id)
        ->where('slug', 'electricity')
        ->firstOrFail();
    $electricity->update(['calculation_factor' => 1]);
    UtilityTariffBand::factory()->create([
        'journal_type_id' => $electricity->id,
        'sort_order' => 0,
        'units' => null,
        'cost_per_unit' => 2,
        'factor' => 1,
    ]);

    $this->actingAs($user)
        ->post(route('invoices.store'), [
            'unit_lease_id' => $lease->id,
            'invoice_date' => '2026-08-28',
            'invoice_month' => '2026-09',
            'lines' => [[
                'kind' => JournalKind::Utility->value,
                'entry_date' => '2026-08-25',
                'journal_type_id' => $electricity->id,
                'utility_billing' => UtilityBilling::Postpaid->value,
                'previous_reading' => '0',
                'current_reading' => '10',
            ]],
        ])
        ->assertRedirect();

    $invoice = Invoice::query()->first();

    expect($invoice->calculated_util)->toBe('20.00')
        ->and($invoice->charged_util)->toBe('20.00')
        ->and($invoice->amount)->toBe('20.00');
});
