<?php

use App\Enums\AppRole;
use App\Enums\JournalKind;
use App\Enums\UtilityBilling;
use App\Models\Invoice;
use App\Models\JournalType;
use App\Models\Role;
use App\Models\UtilityProfile;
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

test('a property manager can create uniquely named utility profiles', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '31', 'Oak');
    activateRentalPortfolioFor($user, [$lease]);

    $this->actingAs($user)
        ->post(route('utility-profiles.store'), [
            'name' => 'Johannesburg 2026',
        ])
        ->assertRedirect();

    $profile = UtilityProfile::query()->where('name', 'Johannesburg 2026')->first();

    expect($profile)->not->toBeNull();

    $this->actingAs($user)
        ->get(route('utility-profiles.show', $profile))
        ->assertSuccessful()
        ->assertSee('Electricity')
        ->assertSee('Water')
        ->assertSee('Gas');

    $this->actingAs($user)
        ->post(route('utility-profiles.store'), [
            'name' => 'Johannesburg 2026',
        ])
        ->assertSessionHasErrors('name');
});

test('a property manager can rename a utility profile', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '34', 'Fir');
    activateRentalPortfolioFor($user, [$lease]);
    $profile = invoiceUtilityProfileFor($user, 'Capetown 2025');

    $this->actingAs($user)
        ->put(route('utility-profiles.update', $profile), [
            'name' => 'JHB City 2026/27',
        ])
        ->assertRedirect(route('utility-profiles.index'))
        ->assertSessionHasNoErrors();

    expect($profile->fresh()->name)->toBe('JHB City 2026/27');
});

test('invoices only offer utilities from the lease id profile', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '32', 'Cedar');
    activateRentalPortfolioFor($user, [$lease]);

    $capeTown = $lease->utilityProfile;
    $joburg = invoiceUtilityProfileFor($user, 'Johannesburg 2026');

    $capeElectricity = JournalType::query()
        ->where('utility_profile_id', $capeTown->id)
        ->where('slug', 'electricity')
        ->firstOrFail();
    $joburgElectricity = JournalType::query()
        ->where('utility_profile_id', $joburg->id)
        ->where('slug', 'electricity')
        ->firstOrFail();

    $this->actingAs($user)
        ->get(route('invoices.create', ['unit_lease_id' => $lease->id]))
        ->assertSuccessful()
        ->assertSee('Capetown 2025')
        ->assertSee('Johannesburg 2026')
        ->assertSee('value="'.$capeTown->id.'" selected', false)
        ->assertSee('value="'.$capeElectricity->id.'"', false)
        ->assertDontSee('value="'.$joburgElectricity->id.'"', false);

    $this->actingAs($user)
        ->post(route('invoices.store'), [
            'unit_lease_id' => $lease->id,
            'invoice_date' => '2026-08-28',
            'invoice_month' => '2026-09',
            'lines' => [[
                'kind' => JournalKind::Utility->value,
                'entry_date' => '2026-08-25',
                'journal_type_id' => $joburgElectricity->id,
                'utility_billing' => UtilityBilling::Prepaid->value,
                'previous_reading' => '0',
                'current_reading' => '10',
                'charged_amount' => '20.00',
            ]],
        ])
        ->assertSessionHasErrors('lines.0.journal_type_id');

    expect(Invoice::query()->count())->toBe(0);
});

test('a lease id can change utility profile during a lease', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '33', 'Willow');
    activateRentalPortfolioFor($user, [$lease]);
    $joburg = invoiceUtilityProfileFor($user, 'Johannesburg 2026');
    $unit = $lease->unit;

    $this->actingAs($user)
        ->put(route('units.update', $unit), leaseScreenSavePayload($unit, [
            'utility_profile_id' => $joburg->id,
        ]))
        ->assertRedirect(route('units.edit', $unit));

    expect($lease->fresh()->utility_profile_id)->toBe($joburg->id);

    $this->actingAs($user)
        ->get(route('invoices.create', ['unit_lease_id' => $lease->id]))
        ->assertSuccessful()
        ->assertSee('Johannesburg 2026')
        ->assertSee('Capetown 2025')
        ->assertSee('value="'.$joburg->id.'" selected', false);
});

test('changing the utility profile on an invoice becomes the lease id default', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '35', 'Maple');
    activateRentalPortfolioFor($user, [$lease]);
    $joburg = invoiceUtilityProfileFor($user, 'Johannesburg 2026');
    $joburgElectricity = JournalType::query()
        ->where('utility_profile_id', $joburg->id)
        ->where('slug', 'electricity')
        ->firstOrFail();

    $this->actingAs($user)
        ->putJson(route('invoices.utility-profile.update'), [
            'unit_lease_id' => $lease->id,
            'utility_profile_id' => $joburg->id,
        ])
        ->assertOk()
        ->assertJson(['ok' => true]);

    expect($lease->fresh()->utility_profile_id)->toBe($joburg->id);

    $this->actingAs($user)
        ->get(route('invoices.create', ['unit_lease_id' => $lease->id]))
        ->assertSuccessful()
        ->assertSee('value="'.$joburg->id.'" selected', false)
        ->assertSee('value="'.$joburgElectricity->id.'"', false)
        ->assertSee('data-max-utility-lines="3"', false);
});

test('saving an invoice with a new utility profile keeps that profile for the lease id', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '36', 'Pine');
    activateRentalPortfolioFor($user, [$lease]);
    $joburg = invoiceUtilityProfileFor($user, 'Johannesburg 2026');
    $joburgElectricity = JournalType::query()
        ->where('utility_profile_id', $joburg->id)
        ->where('slug', 'electricity')
        ->firstOrFail();

    $this->actingAs($user)
        ->post(route('invoices.store'), [
            'unit_lease_id' => $lease->id,
            'utility_profile_id' => $joburg->id,
            'invoice_date' => '2026-08-28',
            'invoice_month' => '2026-09',
            'lines' => [[
                'kind' => JournalKind::Utility->value,
                'entry_date' => '2026-08-25',
                'journal_type_id' => $joburgElectricity->id,
                'utility_billing' => UtilityBilling::Prepaid->value,
                'previous_reading' => '0',
                'current_reading' => '10',
                'charged_amount' => '20.00',
            ]],
        ])
        ->assertRedirect();

    expect($lease->fresh()->utility_profile_id)->toBe($joburg->id)
        ->and(Invoice::query()->count())->toBe(1);
});

test('an invoice cannot add more utility lines than the chosen profile has', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '37', 'Birch');
    activateRentalPortfolioFor($user, [$lease]);

    $types = JournalType::query()
        ->where('utility_profile_id', $lease->utility_profile_id)
        ->where('kind', JournalKind::Utility)
        ->orderBy('id')
        ->get();

    expect($types)->toHaveCount(3);

    $electricity = $types->firstOrFail();
    $lines = array_fill(0, 4, [
        'kind' => JournalKind::Utility->value,
        'entry_date' => '2026-08-25',
        'journal_type_id' => $electricity->id,
        'utility_billing' => UtilityBilling::Prepaid->value,
        'previous_reading' => '0',
        'current_reading' => '1',
        'charged_amount' => '1.00',
    ]);

    $this->actingAs($user)
        ->post(route('invoices.store'), [
            'unit_lease_id' => $lease->id,
            'utility_profile_id' => $lease->utility_profile_id,
            'invoice_date' => '2026-08-28',
            'invoice_month' => '2026-09',
            'lines' => $lines,
        ])
        ->assertSessionHasErrors('lines');

    expect(Invoice::query()->count())->toBe(0);
});
