<?php

use App\Enums\AppRole;
use App\Enums\JournalKind;
use App\Enums\TaxInclusion;
use App\Enums\UtilityBilling;
use App\Models\Invoice;
use App\Models\JournalType;
use App\Models\Manager;
use App\Models\Role;
use App\Models\UnitLease;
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

test('finance invoice tab opens a create form for lease ids in the active portfolio', function () {
    $user = invoiceManager();
    $visible = invoiceLeaseFor($user, '21', 'River House');
    $hidden = invoiceLeaseFor($user, '22', 'Hidden House');
    activateRentalPortfolioFor($user, [$visible]);

    $this->actingAs($user)
        ->get(route('invoices.create'))
        ->assertSuccessful()
        ->assertSee('Finance')
        ->assertSee('Invoice')
        ->assertSee('Create invoice')
        ->assertSee('Lease ID 21')
        ->assertSee('River House')
        ->assertDontSee('Lease ID 22')
        ->assertDontSee('Hidden House');
});

test('the invoice lease picker puts the unit name first in the lease id option', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '21', 'River House');
    $lease->unit()->update([
        'unit_name' => 'Shop A',
        'unit_address' => 'CHU1A',
    ]);
    activateRentalPortfolioFor($user, [$lease]);

    $this->actingAs($user)
        ->get(route('invoices.create'))
        ->assertSuccessful()
        ->assertSee('Shop A · CHU1A · River House · Ivy Invoice · Lease ID 21', false);
});

test('selecting a lease id shows tenant and the debit credit grid', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '8', 'Cup Building');
    activateRentalPortfolioFor($user, [$lease]);

    $html = $this->actingAs($user)
        ->get(route('invoices.create', ['unit_lease_id' => $lease->id]))
        ->assertSuccessful()
        ->assertSee('Lease ID 8')
        ->assertSee('Cup Building')
        ->assertSee('Ivy Invoice')
        ->assertSee('Not saved')
        ->assertSee('Utility')
        ->assertSee('Utility profile')
        ->assertSee('Landlord')
        ->assertSee('Debit / Credit')
        ->assertSee('Rent')
        ->assertSee('Payments')
        ->assertSee('Remove last utility line')
        ->assertSee('Remove last debit / credit line')
        ->getContent();

    expect(substr_count($html, 'data-line="utility"'))->toBe(3)
        ->and(substr_count($html, 'data-line="journal"'))->toBe(4);
});

test('the invoice form shows landlord details next to the utility profile', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '33', 'Elm');
    $lease->landlord->forceFill([
        'title' => null,
        'first_name' => 'Pat',
        'middle_name' => null,
        'surname' => 'Owner',
        'company_name' => 'Owner Holdings',
        'charge_tax' => true,
        'vat_number' => '4123456789',
        'tax_type' => 'VAT',
        'tax_percentage' => '15.00',
        'tax_inclusion' => TaxInclusion::Excluded,
    ])->save();
    activateRentalPortfolioFor($user, [$lease]);

    $this->actingAs($user)
        ->get(route('invoices.create', ['unit_lease_id' => $lease->id]))
        ->assertSuccessful()
        ->assertSee('Utility profile')
        ->assertSee('Landlord')
        ->assertSee('Pat Owner')
        ->assertSee('Owner Holdings')
        ->assertSee('Charge Tax')
        ->assertSee('Yes')
        ->assertSee('4123456789')
        ->assertSee('VAT')
        ->assertSee('15.00%')
        ->assertSee('Excluded from amounts');
});

test('a property manager can create an invoice with rent electricity and a payment', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '5', 'Willow');
    activateRentalPortfolioFor($user, [$lease]);

    $this->actingAs($user)
        ->get(route('invoices.create', ['unit_lease_id' => $lease->id]))
        ->assertSuccessful();

    $rent = JournalType::query()->where('slug', 'rent')->firstOrFail();
    $payment = JournalType::query()->where('slug', 'payments')->firstOrFail();
    $electricity = JournalType::query()->where('slug', 'electricity')->firstOrFail();

    $response = $this->actingAs($user)
        ->post(route('invoices.store'), [
            'unit_lease_id' => $lease->id,
            'invoice_date' => '2026-08-28',
            'invoice_month' => '2026-09',
            'lines' => [
                [
                    'kind' => 'utility',
                    'entry_date' => '2026-08-25',
                    'journal_type_id' => $electricity->id,
                    'utility_billing' => UtilityBilling::Prepaid->value,
                    'previous_reading' => '27',
                    'current_reading' => '28',
                    'calculated_amount' => '1.00',
                    'charged_amount' => '0.00',
                ],
                [
                    'kind' => JournalKind::Debit->value,
                    'entry_date' => '2026-09-01',
                    'journal_type_id' => $rent->id,
                    'amount' => '13000.00',
                    'note' => '',
                ],
                [
                    'kind' => JournalKind::Credit->value,
                    'entry_date' => '2026-08-04',
                    'journal_type_id' => $payment->id,
                    'amount' => '7000.00',
                ],
            ],
        ]);

    $invoice = Invoice::query()->first();

    expect($invoice)->not->toBeNull()
        ->and($invoice->number)->toBe(1)
        ->and($invoice->opening_balance)->toBe('0.00')
        ->and($invoice->amount)->toBe('6000.00')
        ->and($invoice->charged_util)->toBe('0.00')
        ->and($invoice->calculated_util)->toBe('1.00')
        ->and($invoice->journalEntries)->toHaveCount(3);

    $response->assertRedirect(route('invoices.show', $invoice));

    $this->actingAs($user)
        ->get(route('invoices.show', $invoice))
        ->assertSuccessful()
        ->assertSee('INVOICE')
        ->assertSee((string) $invoice->number)
        ->assertSee('Balance Brought Forward')
        ->assertSee('Electricity->PrePaid')
        ->assertSee('Rent')
        ->assertSee('Payments')
        ->assertSee('-R 7000.00')
        ->assertSee('Total Due')
        ->assertSee('R 6000.00')
        ->assertSee('Sep 2026')
        ->assertSee('Banking Details')
        ->assertSee('All amounts are due and payable on the first day of each month');
});

test('the invoice top line uses the lease manager name instead of the workspace nickname', function () {
    $user = invoiceManager();
    $workspace = $user->propertyManager;
    $workspace->forceFill([
        'display_name' => 'WorkspaceNick',
        'nickname' => 'WorkspaceNick',
    ])->save();
    $lease = invoiceLeaseFor($user, '7', 'Maple');
    $manager = Manager::factory()->for($workspace)->create([
        'name' => 'Harbour Management',
        'address' => '1 Quay Street',
        'telephone' => '021 000 1111',
    ]);
    $lease->forceFill(['manager_id' => $manager->id])->save();
    activateRentalPortfolioFor($user, [$lease]);

    $this->actingAs($user)
        ->get(route('invoices.create', ['unit_lease_id' => $lease->id]))
        ->assertSuccessful();

    $rent = JournalType::query()->where('slug', 'rent')->firstOrFail();

    $this->actingAs($user)
        ->post(route('invoices.store'), [
            'unit_lease_id' => $lease->id,
            'invoice_date' => '2026-08-28',
            'invoice_month' => '2026-09',
            'lines' => [
                [
                    'kind' => JournalKind::Debit->value,
                    'entry_date' => '2026-09-01',
                    'journal_type_id' => $rent->id,
                    'amount' => '1000.00',
                ],
            ],
        ]);

    $invoice = Invoice::query()->first();

    expect($invoice)->not->toBeNull()
        ->and($invoice->header()['issuer'])->toBe('Harbour Management');

    $this->actingAs($user)
        ->get(route('invoices.show', $invoice))
        ->assertSuccessful()
        ->assertSee('Harbour Management')
        ->assertDontSee('1 Quay Street')
        ->assertDontSee('Tel: 021 000 1111')
        ->assertDontSee('021 000 1111')
        ->assertDontSee('WorkspaceNick');
});

test('the invoice deposit ref uses the billing ref', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '15', 'Willow');
    $lease->unit()->update(['unit_address' => 'CHU1A']);
    activateRentalPortfolioFor($user, [$lease]);

    $this->actingAs($user)
        ->get(route('invoices.create', ['unit_lease_id' => $lease->id]))
        ->assertSuccessful();

    $rent = JournalType::query()->where('slug', 'rent')->firstOrFail();

    $this->actingAs($user)
        ->post(route('invoices.store'), [
            'unit_lease_id' => $lease->id,
            'invoice_date' => '2026-08-28',
            'invoice_month' => '2026-09',
            'lines' => [[
                'kind' => JournalKind::Debit->value,
                'entry_date' => '2026-09-01',
                'journal_type_id' => $rent->id,
                'amount' => '1000.00',
            ]],
        ]);

    $invoice = Invoice::query()->first();

    expect($invoice)->not->toBeNull()
        ->and($invoice->header()['deposit_ref'])->toBe('CHU1A');

    $this->actingAs($user)
        ->get(route('invoices.show', $invoice))
        ->assertSuccessful()
        ->assertSee('Property Name:')
        ->assertSee('Deposit Ref:')
        ->assertSee('CHU1A');
});

test('the invoice to block puts a person business name above the tenant', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '31', 'Harbour');
    $lease->forceFill([
        'for_business' => true,
        'business_name' => 'River Cafe',
    ])->save();
    $lease->unit()->update([
        'for_business' => true,
        'business_name' => 'River Cafe',
    ]);
    activateRentalPortfolioFor($user, [$lease]);

    $this->actingAs($user)
        ->get(route('invoices.create', ['unit_lease_id' => $lease->id]))
        ->assertSuccessful();

    $rent = JournalType::query()->where('slug', 'rent')->firstOrFail();

    $this->actingAs($user)
        ->post(route('invoices.store'), [
            'unit_lease_id' => $lease->id,
            'invoice_date' => '2026-08-28',
            'invoice_month' => '2026-09',
            'lines' => [[
                'kind' => JournalKind::Debit->value,
                'entry_date' => '2026-09-01',
                'journal_type_id' => $rent->id,
                'amount' => '1000.00',
            ]],
        ]);

    $invoice = Invoice::query()->first();

    expect($invoice)->not->toBeNull()
        ->and($invoice->header()['tenant_name'])->toBe('River Cafe')
        ->and($invoice->header()['tenant_person_name'])->toBe('Ivy Invoice');

    $this->actingAs($user)
        ->get(route('invoices.show', $invoice))
        ->assertSuccessful()
        ->assertSee('TO:')
        ->assertSee('River Cafe')
        ->assertSee('Ivy Invoice')
        ->assertDontSee('River Cafe · Ivy Invoice');
});

test('the invoice to block does not split a company tenant onto two lines', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '32', 'Dockside');
    $lease->tenant()->update([
        'company_name' => 'Harbour Stores Pty',
        'company_registration_number' => '2020/111',
    ]);
    $lease->forceFill([
        'for_business' => true,
        'business_name' => 'Harbour Stores Pty',
    ])->save();
    $lease->unit()->update([
        'for_business' => true,
        'business_name' => 'Harbour Stores Pty',
    ]);
    activateRentalPortfolioFor($user, [$lease]);

    $this->actingAs($user)
        ->get(route('invoices.create', ['unit_lease_id' => $lease->id]))
        ->assertSuccessful();

    $rent = JournalType::query()->where('slug', 'rent')->firstOrFail();

    $this->actingAs($user)
        ->post(route('invoices.store'), [
            'unit_lease_id' => $lease->id,
            'invoice_date' => '2026-08-28',
            'invoice_month' => '2026-09',
            'lines' => [[
                'kind' => JournalKind::Debit->value,
                'entry_date' => '2026-09-01',
                'journal_type_id' => $rent->id,
                'amount' => '1000.00',
            ]],
        ]);

    $invoice = Invoice::query()->first();

    expect($invoice)->not->toBeNull()
        ->and($invoice->header()['tenant_name'])->toBe('Harbour Stores Pty')
        ->and($invoice->header()['tenant_person_name'])->toBeNull();

    $html = $this->actingAs($user)
        ->get(route('invoices.show', $invoice))
        ->assertSuccessful()
        ->assertSee('TO:')
        ->assertSee('Harbour Stores Pty')
        ->getContent();

    expect(substr_count($html, 'Ivy Invoice'))->toBe(0);
});

test('charged utility is debited to the invoice total', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '9', 'Cedar');
    activateRentalPortfolioFor($user, [$lease]);

    $this->actingAs($user)
        ->get(route('invoices.create', ['unit_lease_id' => $lease->id]))
        ->assertSuccessful();

    $rent = JournalType::query()->where('slug', 'rent')->firstOrFail();
    $payment = JournalType::query()->where('slug', 'payments')->firstOrFail();
    $electricity = JournalType::query()->where('slug', 'electricity')->firstOrFail();

    $this->actingAs($user)
        ->post(route('invoices.store'), [
            'unit_lease_id' => $lease->id,
            'invoice_date' => '2026-08-28',
            'invoice_month' => '2026-09',
            'lines' => [
                [
                    'entry_date' => '2026-08-25',
                    'journal_type_id' => $electricity->id,
                    'utility_billing' => UtilityBilling::Postpaid->value,
                    'previous_reading' => '27',
                    'current_reading' => '28',
                    'calculated_amount' => '1.00',
                    'charged_amount' => '250.00',
                ],
                [
                    'kind' => JournalKind::Debit->value,
                    'entry_date' => '2026-09-01',
                    'journal_type_id' => $rent->id,
                    'amount' => '13000.00',
                ],
                [
                    'kind' => JournalKind::Credit->value,
                    'entry_date' => '2026-08-04',
                    'journal_type_id' => $payment->id,
                    'amount' => '7000.00',
                ],
            ],
        ])
        ->assertRedirect();

    $invoice = Invoice::query()->first();
    $utility = $invoice->journalEntries->firstWhere('kind', JournalKind::Utility);

    expect($invoice->amount)->toBe('6250.00')
        ->and($invoice->charged_util)->toBe('250.00')
        ->and($invoice->calculated_util)->toBe('1.00')
        ->and($utility?->amount)->toBe('250.00');

    $this->actingAs($user)
        ->get(route('invoices.show', $invoice))
        ->assertSuccessful()
        ->assertSee('Electricity->PostPaid')
        ->assertSee('R 250.00')
        ->assertSee('Total Due')
        ->assertSee('R 6250.00');
});

test('prepaid utility stores a zero charged amount', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '19', 'Beech');
    activateRentalPortfolioFor($user, [$lease]);

    $this->actingAs($user)
        ->get(route('invoices.create', ['unit_lease_id' => $lease->id]))
        ->assertSuccessful();

    $electricity = JournalType::query()->where('slug', 'electricity')->firstOrFail();

    $this->actingAs($user)
        ->post(route('invoices.store'), [
            'unit_lease_id' => $lease->id,
            'invoice_date' => '2026-08-28',
            'invoice_month' => '2026-09',
            'lines' => [[
                'kind' => 'utility',
                'entry_date' => '2026-08-25',
                'journal_type_id' => $electricity->id,
                'utility_billing' => UtilityBilling::Prepaid->value,
                'previous_reading' => '27',
                'current_reading' => '28',
                'calculated_amount' => '85.50',
                'charged_amount' => '85.50',
            ]],
        ])
        ->assertRedirect();

    $invoice = Invoice::query()->first();
    $utility = $invoice->journalEntries->firstWhere('kind', JournalKind::Utility);

    expect($invoice->calculated_util)->toBe('85.50')
        ->and($invoice->charged_util)->toBe('0.00')
        ->and($invoice->amount)->toBe('0.00')
        ->and($utility?->amount)->toBe('0.00');
});

test('the next invoice for a rental carries the previous total as the opening balance', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '3', 'Oak');
    activateRentalPortfolioFor($user, [$lease]);

    $this->actingAs($user)
        ->get(route('invoices.create', ['unit_lease_id' => $lease->id]));

    $rent = JournalType::query()->where('slug', 'rent')->firstOrFail();

    $this->actingAs($user)
        ->post(route('invoices.store'), [
            'unit_lease_id' => $lease->id,
            'invoice_date' => '2026-08-28',
            'invoice_month' => '2026-08',
            'lines' => [[
                'kind' => 'debit',
                'entry_date' => '2026-08-01',
                'journal_type_id' => $rent->id,
                'amount' => '7000.00',
            ]],
        ])
        ->assertRedirect();

    $this->actingAs($user)
        ->post(route('invoices.store'), [
            'unit_lease_id' => $lease->id,
            'invoice_date' => '2026-09-28',
            'invoice_month' => '2026-09',
            'lines' => [[
                'kind' => 'debit',
                'entry_date' => '2026-09-01',
                'journal_type_id' => $rent->id,
                'amount' => '7000.00',
            ]],
        ])
        ->assertRedirect();

    $invoices = Invoice::query()->orderBy('number')->get();

    expect($invoices)->toHaveCount(2)
        ->and($invoices[0]->amount)->toBe('7000.00')
        ->and($invoices[1]->opening_balance)->toBe('7000.00')
        ->and($invoices[1]->amount)->toBe('14000.00')
        ->and($invoices[1]->number)->toBe(2);
});

test('the next invoice pre-fills previous readings from the last invoice current readings', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '10', 'Poplar');
    activateRentalPortfolioFor($user, [$lease]);

    $electricity = JournalType::query()->where('slug', 'electricity')->firstOrFail();
    $water = JournalType::query()->where('slug', 'water')->firstOrFail();

    $this->actingAs($user)
        ->post(route('invoices.store'), [
            'unit_lease_id' => $lease->id,
            'invoice_date' => '2026-08-28',
            'invoice_month' => '2026-08',
            'lines' => [
                [
                    'kind' => 'utility',
                    'entry_date' => '2026-08-25',
                    'journal_type_id' => $electricity->id,
                    'utility_billing' => UtilityBilling::Prepaid->value,
                    'previous_reading' => '27',
                    'current_reading' => '28',
                    'charged_amount' => '0.00',
                ],
                [
                    'kind' => 'utility',
                    'entry_date' => '2026-08-25',
                    'journal_type_id' => $water->id,
                    'utility_billing' => UtilityBilling::Postpaid->value,
                    'previous_reading' => '100',
                    'current_reading' => '115.5',
                    'charged_amount' => '0.00',
                ],
            ],
        ])
        ->assertRedirect();

    $html = $this->actingAs($user)
        ->get(route('invoices.create', ['unit_lease_id' => $lease->id]))
        ->assertSuccessful()
        ->assertSee('data-slug="electricity" selected', false)
        ->assertSee('data-slug="water" selected', false)
        ->getContent();

    expect($html)
        ->toContain('name="lines[0][previous_reading]" value="28.00"')
        ->toContain('name="lines[1][previous_reading]" value="115.50"')
        ->toContain('name="lines[0][current_reading]" value=""')
        ->toContain('"electricity":"28.00"')
        ->toContain('"water":"115.50"');
});

test('a property manager cannot invoice a lease id outside the active portfolio', function () {
    $user = invoiceManager();
    $visible = invoiceLeaseFor($user, '1', 'Visible');
    $hidden = invoiceLeaseFor($user, '2', 'Other');
    activateRentalPortfolioFor($user, [$visible]);

    $this->actingAs($user)
        ->from(route('invoices.create'))
        ->post(route('invoices.store'), [
            'unit_lease_id' => $hidden->id,
            'invoice_date' => '2026-09-01',
            'invoice_month' => '2026-09',
        ])
        ->assertRedirect(route('invoices.create'))
        ->assertSessionHasErrors('unit_lease_id');

    expect(Invoice::query()->count())->toBe(0);
});

test('guests cannot open the invoice form', function () {
    $this->get(route('invoices.create'))
        ->assertRedirect(route('login'));
});

test('debit credit and utility types have separate pages', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '4', 'Pine');
    activateRentalPortfolioFor($user, [$lease]);

    $this->actingAs($user)
        ->get(route('debit-types.index'))
        ->assertSuccessful()
        ->assertSee('Debit types')
        ->assertSee('Rent')
        ->assertDontSee('Payments')
        ->assertDontSee('Electricity');

    $this->actingAs($user)
        ->get(route('credit-types.index'))
        ->assertSuccessful()
        ->assertSee('Credit types')
        ->assertSee('Payments')
        ->assertDontSee('Electricity');

    $profile = $lease->utilityProfile;

    $this->actingAs($user)
        ->get(route('utility-profiles.show', $profile))
        ->assertSuccessful()
        ->assertSee('Capetown 2025')
        ->assertSee('Electricity')
        ->assertSee('Water')
        ->assertSee('Gas')
        ->assertDontSee('Payments');

    $this->actingAs($user)
        ->post(route('journal-types.store'), [
            'kind' => JournalKind::Debit->value,
            'name' => 'Parking',
        ])
        ->assertRedirect(route('debit-types.index'));

    $this->actingAs($user)
        ->post(route('journal-types.store'), [
            'kind' => JournalKind::Utility->value,
            'utility_profile_id' => $profile->id,
            'name' => 'Refuse',
        ])
        ->assertRedirect(route('utility-profiles.show', $profile));

    $this->actingAs($user)
        ->get(route('invoices.create', ['unit_lease_id' => $lease->id]))
        ->assertSuccessful()
        ->assertSee('Parking')
        ->assertSee('Refuse');
});

test('an old invoice can be viewed or opened for editing and saved', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '11', 'Elm');
    activateRentalPortfolioFor($user, [$lease]);

    $this->actingAs($user)
        ->get(route('invoices.create', ['unit_lease_id' => $lease->id]))
        ->assertSuccessful();

    $rent = JournalType::query()->where('slug', 'rent')->firstOrFail();
    $electricity = JournalType::query()->where('slug', 'electricity')->firstOrFail();

    $this->actingAs($user)
        ->post(route('invoices.store'), [
            'unit_lease_id' => $lease->id,
            'invoice_date' => '2026-08-28',
            'invoice_month' => '2026-08',
            'lines' => [
                [
                    'kind' => 'utility',
                    'entry_date' => '2026-08-25',
                    'journal_type_id' => $electricity->id,
                    'utility_billing' => UtilityBilling::Prepaid->value,
                    'previous_reading' => '27',
                    'current_reading' => '28',
                    'calculated_amount' => '1.00',
                    'charged_amount' => '0.00',
                ],
                [
                    'kind' => JournalKind::Debit->value,
                    'entry_date' => '2026-08-01',
                    'journal_type_id' => $rent->id,
                    'amount' => '13000.00',
                ],
            ],
        ])
        ->assertRedirect();

    $invoice = Invoice::query()->first();

    $this->actingAs($user)
        ->get(route('invoices.create', ['unit_lease_id' => $lease->id]))
        ->assertSuccessful()
        ->assertSee('Pick old invoice')
        ->assertSee('View')
        ->assertSee('Edit')
        ->assertSee('data-view-url="'.route('invoices.show', $invoice).'"', false)
        ->assertSee('data-edit-url="'.route('invoices.edit', $invoice).'"', false);

    $this->actingAs($user)
        ->get(route('invoices.show', $invoice))
        ->assertSuccessful()
        ->assertSee('href="'.route('invoices.edit', $invoice).'"', false);

    $html = $this->actingAs($user)
        ->get(route('invoices.edit', $invoice))
        ->assertSuccessful()
        ->assertSee('Edit invoice')
        ->assertSee('Editing')
        ->assertSee((string) $invoice->number)
        ->assertSee('data-slug="electricity" selected', false)
        ->getContent();

    expect($html)
        ->toContain('name="lines[0][previous_reading]" value="27.00"')
        ->toContain('name="lines[0][current_reading]" value="28.00"')
        ->toContain('value="13000.00"');

    $this->actingAs($user)
        ->put(route('invoices.update', $invoice), [
            'unit_lease_id' => $lease->id,
            'invoice_date' => '2026-08-28',
            'invoice_month' => '2026-08',
            'lines' => [
                [
                    'kind' => 'utility',
                    'entry_date' => '2026-08-25',
                    'journal_type_id' => $electricity->id,
                    'utility_billing' => UtilityBilling::Postpaid->value,
                    'previous_reading' => '27',
                    'current_reading' => '29',
                    'calculated_amount' => '2.00',
                    'charged_amount' => '50.00',
                ],
                [
                    'kind' => JournalKind::Debit->value,
                    'entry_date' => '2026-08-01',
                    'journal_type_id' => $rent->id,
                    'amount' => '14000.00',
                ],
            ],
        ])
        ->assertRedirect(route('invoices.show', $invoice));

    $invoice->refresh();

    expect(Invoice::query()->count())->toBe(1)
        ->and($invoice->number)->toBe(1)
        ->and($invoice->amount)->toBe('14050.00')
        ->and($invoice->charged_util)->toBe('50.00')
        ->and($invoice->journalEntries)->toHaveCount(2)
        ->and($invoice->journalEntries->firstWhere('kind', JournalKind::Debit)?->amount)->toBe('14000.00');
});

test('editing an earlier invoice updates later opening balances', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '12', 'Ash');
    activateRentalPortfolioFor($user, [$lease]);

    $this->actingAs($user)
        ->get(route('invoices.create', ['unit_lease_id' => $lease->id]))
        ->assertSuccessful();

    $rent = JournalType::query()->where('slug', 'rent')->firstOrFail();

    $this->actingAs($user)
        ->post(route('invoices.store'), [
            'unit_lease_id' => $lease->id,
            'invoice_date' => '2026-08-01',
            'invoice_month' => '2026-08',
            'lines' => [[
                'kind' => JournalKind::Debit->value,
                'entry_date' => '2026-08-01',
                'journal_type_id' => $rent->id,
                'amount' => '7000.00',
            ]],
        ])
        ->assertRedirect();

    $this->actingAs($user)
        ->post(route('invoices.store'), [
            'unit_lease_id' => $lease->id,
            'invoice_date' => '2026-09-01',
            'invoice_month' => '2026-09',
            'lines' => [[
                'kind' => JournalKind::Debit->value,
                'entry_date' => '2026-09-01',
                'journal_type_id' => $rent->id,
                'amount' => '7000.00',
            ]],
        ])
        ->assertRedirect();

    $first = Invoice::query()->orderBy('number')->first();
    $second = Invoice::query()->orderBy('number')->skip(1)->first();

    expect($second->opening_balance)->toBe('7000.00')
        ->and($second->amount)->toBe('14000.00');

    $this->actingAs($user)
        ->put(route('invoices.update', $first), [
            'unit_lease_id' => $lease->id,
            'invoice_date' => '2026-08-01',
            'invoice_month' => '2026-08',
            'lines' => [[
                'kind' => JournalKind::Debit->value,
                'entry_date' => '2026-08-01',
                'journal_type_id' => $rent->id,
                'amount' => '8000.00',
            ]],
        ])
        ->assertRedirect();

    expect($first->fresh()->amount)->toBe('8000.00')
        ->and($first->fresh()->number)->toBe(1)
        ->and($second->fresh()->opening_balance)->toBe('8000.00')
        ->and($second->fresh()->amount)->toBe('15000.00');
});

test('excluded tax is added below a subtotal on the invoice', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '31', 'Oak');
    chargeInvoiceLandlordTax($lease, TaxInclusion::Excluded);
    activateRentalPortfolioFor($user, [$lease]);

    $this->actingAs($user)
        ->get(route('invoices.create', ['unit_lease_id' => $lease->id]))
        ->assertSuccessful();

    $rent = JournalType::query()->where('slug', 'rent')->firstOrFail();
    $payment = JournalType::query()->where('slug', 'payments')->firstOrFail();
    $electricity = JournalType::query()->where('slug', 'electricity')->firstOrFail();

    $this->actingAs($user)
        ->post(route('invoices.store'), [
            'unit_lease_id' => $lease->id,
            'invoice_date' => '2026-08-28',
            'invoice_month' => '2026-09',
            'lines' => [
                [
                    'kind' => JournalKind::Debit->value,
                    'entry_date' => '2026-09-01',
                    'journal_type_id' => $rent->id,
                    'amount' => '10000.00',
                ],
                [
                    'kind' => 'utility',
                    'entry_date' => '2026-08-25',
                    'journal_type_id' => $electricity->id,
                    'utility_billing' => UtilityBilling::Postpaid->value,
                    'previous_reading' => '10',
                    'current_reading' => '20',
                    'calculated_amount' => '200.00',
                    'charged_amount' => '200.00',
                ],
                [
                    'kind' => JournalKind::Credit->value,
                    'entry_date' => '2026-08-04',
                    'journal_type_id' => $payment->id,
                    'amount' => '5000.00',
                ],
            ],
        ])
        ->assertRedirect();

    $invoice = Invoice::query()->first();

    expect($invoice->amount)->toBe('6730.00')
        ->and($invoice->taxBreakdown()->taxAmount)->toBe(1530.0)
        ->and($invoice->taxBreakdown()->lineLabel())->toBe('VAT @ 15%');

    $this->actingAs($user)
        ->get(route('invoices.show', $invoice))
        ->assertSuccessful()
        ->assertSee('Subtotal')
        ->assertSee('R 5200.00')
        ->assertSee('VAT @ 15%')
        ->assertSee('R 1530.00')
        ->assertSee('Total Due')
        ->assertSee('R 6730.00')
        ->assertDontSee('VAT @ 15% included');
});

test('included tax is extracted so the invoice shows exclusive subtotal plus tax', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '32', 'Pine');
    chargeInvoiceLandlordTax($lease, TaxInclusion::Included);
    activateRentalPortfolioFor($user, [$lease]);

    $this->actingAs($user)
        ->get(route('invoices.create', ['unit_lease_id' => $lease->id]))
        ->assertSuccessful();

    $rent = JournalType::query()->where('slug', 'rent')->firstOrFail();
    $payment = JournalType::query()->where('slug', 'payments')->firstOrFail();

    $this->actingAs($user)
        ->post(route('invoices.store'), [
            'unit_lease_id' => $lease->id,
            'invoice_date' => '2026-08-28',
            'invoice_month' => '2026-09',
            'lines' => [
                [
                    'kind' => JournalKind::Debit->value,
                    'entry_date' => '2026-09-01',
                    'journal_type_id' => $rent->id,
                    'amount' => '11500.00',
                ],
                [
                    'kind' => JournalKind::Credit->value,
                    'entry_date' => '2026-08-04',
                    'journal_type_id' => $payment->id,
                    'amount' => '1500.00',
                ],
            ],
        ])
        ->assertRedirect();

    $invoice = Invoice::query()->first();

    expect($invoice->amount)->toBe('10000.00')
        ->and($invoice->taxBreakdown()->taxAmount)->toBe(1500.0)
        ->and($invoice->taxBreakdown()->lineLabel())->toBe('VAT @ 15% included');

    $this->actingAs($user)
        ->get(route('invoices.show', $invoice))
        ->assertSuccessful()
        ->assertSee('Subtotal')
        ->assertSee('R 8500.00')
        ->assertSee('VAT @ 15% included')
        ->assertSee('R 1500.00')
        ->assertSee('Total Due')
        ->assertSee('R 10000.00');
});

function chargeInvoiceLandlordTax(UnitLease $lease, TaxInclusion $inclusion): void
{
    $lease->landlord->forceFill([
        'charge_tax' => true,
        'vat_number' => '4123456789',
        'tax_type' => 'VAT',
        'tax_percentage' => '15.00',
        'tax_inclusion' => $inclusion,
    ])->save();
}
