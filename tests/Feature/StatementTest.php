<?php

use App\Actions\IssueInvoice;
use App\Enums\AppRole;
use App\Enums\JournalKind;
use App\Models\JournalType;
use App\Models\Role;
use App\Support\DefaultJournalTypes;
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

test('finance statements tab opens a lease picker for lease ids in the active portfolio', function () {
    $user = invoiceManager();
    $visible = invoiceLeaseFor($user, '21', 'River House');
    $hidden = invoiceLeaseFor($user, '22', 'Hidden House');
    activateRentalPortfolioFor($user, [$visible]);

    $this->actingAs($user)
        ->get(route('statements.create'))
        ->assertSuccessful()
        ->assertSee('Finance')
        ->assertSee('Statements')
        ->assertSee('Choose a lease ID')
        ->assertSee('Lease ID 21')
        ->assertSee('River House')
        ->assertDontSee('Lease ID 22')
        ->assertDontSee('Hidden House');
});

test('the statement lease picker puts the unit name first in the lease id option', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '21', 'River House');
    $lease->unit()->update([
        'unit_name' => 'Shop A',
        'unit_address' => 'CHU1A',
    ]);
    activateRentalPortfolioFor($user, [$lease]);

    $this->actingAs($user)
        ->get(route('statements.create'))
        ->assertSuccessful()
        ->assertSee('Shop A · CHU1A · River House · Ivy Invoice · Lease ID 21', false);
});

test('selecting a lease id shows the statement start and end dates', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '8', 'Cup Building');
    activateRentalPortfolioFor($user, [$lease]);

    $this->actingAs($user)
        ->get(route('statements.create', ['unit_lease_id' => $lease->id]))
        ->assertSuccessful()
        ->assertSee('Lease ID 8')
        ->assertSee('Start date')
        ->assertSee('End date')
        ->assertSee('View statement');
});

test('a property manager can generate a statement of account for a lease period', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '12', 'Willow');
    activateRentalPortfolioFor($user, [$lease]);
    DefaultJournalTypes::ensureFor($user->propertyManager);

    $rent = JournalType::query()->where('slug', 'rent')->firstOrFail();
    $payment = JournalType::query()->where('slug', 'payments')->firstOrFail();
    $issueInvoice = app(IssueInvoice::class);

    $issueInvoice($lease, [
        'invoice_date' => '2026-01-05',
        'invoice_month' => '2026-01',
        'lines' => [
            [
                'kind' => JournalKind::Debit->value,
                'entry_date' => '2026-01-01',
                'journal_type_id' => $rent->id,
                'amount' => '10000.00',
            ],
            [
                'kind' => JournalKind::Credit->value,
                'entry_date' => '2026-01-10',
                'journal_type_id' => $payment->id,
                'amount' => '4000.00',
            ],
        ],
    ], $user);

    $issueInvoice($lease->fresh(), [
        'invoice_date' => '2026-02-05',
        'invoice_month' => '2026-02',
        'lines' => [
            [
                'kind' => JournalKind::Debit->value,
                'entry_date' => '2026-02-01',
                'journal_type_id' => $rent->id,
                'amount' => '10000.00',
            ],
        ],
    ], $user);

    $this->actingAs($user)
        ->get(route('statements.show', [
            'unit_lease_id' => $lease->id,
            'start_date' => '2026-01-01',
            'end_date' => '2026-01-31',
        ]))
        ->assertSuccessful()
        ->assertSee('STATEMENT')
        ->assertSee('OF ACCOUNT')
        ->assertSee('Balance brought forward')
        ->assertSee('Amount due')
        ->assertSee('Ageing analysis')
        ->assertSee('INV 1')
        ->assertSee('Rent')
        ->assertSee('Payments')
        ->assertSee('R 10000.00')
        ->assertSee('R 4000.00')
        ->assertSee('R 6000.00')
        ->assertDontSee('INV 2')
        ->assertDontSee('Lease ID 12')
        ->assertDontSee('ACCOUNT No.');
});

test('a later statement period brings the previous closing balance forward', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '12', 'Willow');
    activateRentalPortfolioFor($user, [$lease]);
    DefaultJournalTypes::ensureFor($user->propertyManager);

    $rent = JournalType::query()->where('slug', 'rent')->firstOrFail();
    $issueInvoice = app(IssueInvoice::class);

    $issueInvoice($lease, [
        'invoice_date' => '2026-01-05',
        'invoice_month' => '2026-01',
        'lines' => [
            [
                'kind' => JournalKind::Debit->value,
                'entry_date' => '2026-01-01',
                'journal_type_id' => $rent->id,
                'amount' => '10000.00',
            ],
        ],
    ], $user);

    $issueInvoice($lease->fresh(), [
        'invoice_date' => '2026-02-05',
        'invoice_month' => '2026-02',
        'lines' => [
            [
                'kind' => JournalKind::Debit->value,
                'entry_date' => '2026-02-01',
                'journal_type_id' => $rent->id,
                'amount' => '2500.00',
            ],
        ],
    ], $user);

    $this->actingAs($user)
        ->get(route('statements.show', [
            'unit_lease_id' => $lease->id,
            'start_date' => '2026-02-01',
            'end_date' => '2026-02-28',
        ]))
        ->assertSuccessful()
        ->assertSee('INV 2')
        ->assertSee('R 2500.00')
        ->assertSee('R 10000.00')
        ->assertSee('R 12500.00')
        ->assertDontSee('INV 1');
});

test('the statement period cannot end before it starts', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '9', 'Oak');
    activateRentalPortfolioFor($user, [$lease]);

    $this->actingAs($user)
        ->from(route('statements.create', ['unit_lease_id' => $lease->id]))
        ->get(route('statements.show', [
            'unit_lease_id' => $lease->id,
            'start_date' => '2026-03-01',
            'end_date' => '2026-02-01',
        ]))
        ->assertRedirect(route('statements.create', [
            'unit_lease_id' => $lease->id,
            'start_date' => '2026-03-01',
            'end_date' => '2026-02-01',
        ]))
        ->assertSessionHasErrors('end_date');
});

test('a property manager cannot generate a statement for a lease outside the active portfolio', function () {
    $user = invoiceManager();
    $visible = invoiceLeaseFor($user, '21', 'River House');
    $hidden = invoiceLeaseFor($user, '22', 'Hidden House');
    activateRentalPortfolioFor($user, [$visible]);

    $this->actingAs($user)
        ->get(route('statements.show', [
            'unit_lease_id' => $hidden->id,
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ]))
        ->assertSessionHasErrors('unit_lease_id');
});

test('guests cannot open the statement form', function () {
    $this->get(route('statements.create'))
        ->assertRedirect(route('login'));
});
