<?php

use App\Enums\AppRole;
use App\Enums\JournalKind;
use App\Enums\UtilityBilling;
use App\Models\Invoice;
use App\Models\JournalEntry;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Support\HistoricalInvoiceWorkbook;

uses(RefreshDatabase::class);

beforeEach(function () {
    foreach (AppRole::cases() as $role) {
        Role::query()->firstOrCreate(
            ['number' => $role->value],
            ['name' => $role->label()]
        );
    }
});

test('the lease id list and lease screen offer import next to edit', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '16', 'Conrad Heights');
    activateRentalPortfolioFor($user, [$lease]);

    $this->actingAs($user)
        ->get(route('property-details.rental-ids'))
        ->assertSuccessful()
        ->assertSee('>Lease</a>', false)
        ->assertSee('Import')
        ->assertSee(route('property-details.rental-ids.invoices.import', [
            'unitLease' => $lease,
            'from' => 'rental-ids',
        ]), false);

    $this->actingAs($user)
        ->get(route('units.edit', ['unit' => $lease->unit, 'from' => 'rental-ids']))
        ->assertSuccessful()
        ->assertSee('Edit')
        ->assertSee('Import')
        ->assertSee('/invoices/import', false);
});

test('a property manager can import historical invoices onto a lease id', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '8', 'Conrad Heights');
    activateRentalPortfolioFor($user, [$lease]);

    $file = HistoricalInvoiceWorkbook::fake([
        [
            'invoice_date' => '2022-05-29',
            'legacy_number' => 5708,
            'opening_balance' => 6300.39,
            'invoice_total' => 6604.29,
            'utility_a' => [
                'name' => 'Electricity',
                'billing' => 'PostPaid',
                'start' => 65288.4,
                'end' => 65818.0,
                'units' => 529.6,
                'calculated' => 942.06,
                'charged' => 874.61,
            ],
            'utility_b' => [
                'name' => 'Water',
                'billing' => 'PostPaid',
                'start' => 144.2281,
                'end' => 157.7178,
                'units' => 13.4897,
                'calculated' => 229.68,
                'charged' => 229.68,
            ],
            'trans1' => ['type' => 'Debit (+)', 'subtype' => 'Rent', 'cost' => 5500],
            'trans2' => ['type' => 'Credit (-)', 'subtype' => 'Payments', 'cost' => 6300.39],
        ],
        [
            'invoice_date' => '2022-06-28',
            'legacy_number' => 5808,
            'opening_balance' => 6604.29,
            'invoice_total' => 6880.23,
            'utility_a' => [
                'name' => 'Electricity',
                'billing' => 'PostPaid',
                'start' => 65818.0,
                'end' => 66420.1,
                'units' => 602.1,
                'calculated' => 0,
                'charged' => 1010.90,
            ],
            'utility_b' => [
                'name' => 'Water',
                'billing' => 'PostPaid',
                'start' => 157.7178,
                'end' => 176.0103,
                'units' => 18.2925,
                'calculated' => 369.33,
                'charged' => 369.33,
            ],
            'trans1' => ['type' => 'Debit (+)', 'subtype' => 'Rent', 'cost' => 5500],
            'trans2' => ['type' => 'Credit (-)', 'subtype' => 'Payments', 'cost' => 6604.29],
        ],
    ]);

    $this->actingAs($user)
        ->get(route('property-details.rental-ids.invoices.import', [
            'unitLease' => $lease,
            'from' => 'rental-ids',
        ]))
        ->assertSuccessful()
        ->assertSee('Import invoices')
        ->assertSee('Lease ID 8');

    $this->actingAs($user)
        ->post(route('property-details.rental-ids.invoices.import.store', $lease), [
            'spreadsheet' => $file,
            'from' => 'rental-ids',
        ])
        ->assertRedirect(route('property-details.rental-ids'))
        ->assertSessionHas('success', 'Imported 2 invoices for Lease ID 8.');

    $invoices = Invoice::query()->orderBy('invoice_date')->orderBy('id')->get();

    expect($invoices)->toHaveCount(2)
        ->and($invoices[0]->number)->toBe(1)
        ->and($invoices[0]->unit_lease_id)->toBe($lease->id)
        ->and((float) $invoices[0]->opening_balance)->toBe(6300.39)
        ->and((float) $invoices[0]->amount)->toBe(6604.29)
        ->and($invoices[0]->description)->toBe('Imported from INV 5708')
        ->and($invoices[1]->number)->toBe(2)
        ->and((float) $invoices[1]->opening_balance)->toBe(6604.29)
        ->and((float) $invoices[1]->amount)->toBe(6880.23)
        ->and($invoices[1]->description)->toBe('Imported from INV 5808');

    $firstLines = JournalEntry::query()
        ->where('invoice_id', $invoices[0]->id)
        ->orderBy('sort_order')
        ->get();

    expect($firstLines->pluck('kind')->all())->toBe([
        JournalKind::Utility,
        JournalKind::Utility,
        JournalKind::Debit,
        JournalKind::Credit,
    ])
        ->and($firstLines[0]->utility_billing)->toBe(UtilityBilling::Postpaid)
        ->and((float) $firstLines[0]->amount)->toBe(874.61)
        ->and((float) $firstLines[2]->amount)->toBe(5500.00)
        ->and((float) $firstLines[3]->amount)->toBe(6300.39);
});

test('import rejects a non excel upload', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '8', 'Conrad Heights');
    activateRentalPortfolioFor($user, [$lease]);

    $this->actingAs($user)
        ->from(route('property-details.rental-ids.invoices.import', $lease))
        ->post(route('property-details.rental-ids.invoices.import.store', $lease), [
            'spreadsheet' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
        ])
        ->assertRedirect(route('property-details.rental-ids.invoices.import', $lease))
        ->assertSessionHasErrors('spreadsheet');

    expect(Invoice::query()->count())->toBe(0);
});

test('import is limited to lease ids in the active portfolio', function () {
    $user = invoiceManager();
    $visible = invoiceLeaseFor($user, '8', 'Conrad Heights');
    $hidden = invoiceLeaseFor($user, '9', 'Other House');
    activateRentalPortfolioFor($user, [$visible]);

    $this->actingAs($user)
        ->get(route('property-details.rental-ids.invoices.import', $hidden))
        ->assertNotFound();

    $this->actingAs($user)
        ->post(route('property-details.rental-ids.invoices.import.store', $hidden), [
            'spreadsheet' => HistoricalInvoiceWorkbook::fake([
                [
                    'invoice_date' => '2022-05-29',
                    'legacy_number' => 1,
                    'opening_balance' => 0,
                    'trans1' => ['type' => 'Debit (+)', 'subtype' => 'Rent', 'cost' => 100],
                ],
            ]),
        ])
        ->assertNotFound();
});
