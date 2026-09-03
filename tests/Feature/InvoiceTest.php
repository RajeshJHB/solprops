<?php

use App\Enums\AppRole;
use App\Enums\JournalKind;
use App\Enums\UnitConfiguration;
use App\Enums\UtilityBilling;
use App\Models\Invoice;
use App\Models\JournalType;
use App\Models\Landlord;
use App\Models\Property;
use App\Models\PropertyManager;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\UnitLease;
use App\Models\User;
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

function invoiceManager(): User
{
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    PropertyManager::factory()->for($user)->create();

    return $user->fresh(['propertyManager', 'roles']);
}

function invoiceLeaseFor(User $user, string $rentalId, string $building, ?Tenant $tenant = null): UnitLease
{
    $workspace = $user->propertyManager;
    $property = Property::factory()->for($workspace)->create([
        'building_name' => $building,
        'building_nick_name' => $building,
        'building_address' => '90 Blairgowrie Drive',
        'unit_configuration' => UnitConfiguration::Single,
    ]);
    $landlord = Landlord::factory()->for($workspace)->create();
    $tenant ??= Tenant::factory()->for($workspace)->create([
        'title' => null,
        'name' => 'Ivy',
        'middle_name' => null,
        'surname' => 'Invoice',
        'company_name' => null,
        'company_registration_number' => null,
        'tax_number' => null,
    ]);
    $unit = Unit::factory()->create([
        'property_manager_id' => $workspace->id,
        'property_id' => $property->id,
        'landlord_id' => $landlord->id,
        'tenant_id' => $tenant->id,
        'unit_custom_id' => $rentalId,
        'lease_start_date' => '2026-01-01',
        'lease_end_date' => '2026-12-31',
        'rental_active' => true,
    ]);

    return UnitLease::query()->where('unit_id', $unit->id)->firstOrFail();
}

test('finance invoice tab opens a create form for rental ids in the active portfolio', function () {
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
        ->assertSee('Rental ID 21')
        ->assertSee('River House')
        ->assertDontSee('Rental ID 22')
        ->assertDontSee('Hidden House');
});

test('selecting a rental id shows tenant and the debit credit grid', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '8', 'Cup Building');
    activateRentalPortfolioFor($user, [$lease]);

    $html = $this->actingAs($user)
        ->get(route('invoices.create', ['unit_lease_id' => $lease->id]))
        ->assertSuccessful()
        ->assertSee('Rental ID 8')
        ->assertSee('Cup Building')
        ->assertSee('Ivy Invoice')
        ->assertSee('Not saved')
        ->assertSee('Utility')
        ->assertSee('Debit / Credit')
        ->assertSee('Rent')
        ->assertSee('Payments')
        ->assertSee('Remove last utility line')
        ->assertSee('Remove last debit / credit line')
        ->getContent();

    expect(substr_count($html, 'data-line="utility"'))->toBe(3)
        ->and(substr_count($html, 'data-line="journal"'))->toBe(4);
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
        ->assertSee('-R 7,000.00')
        ->assertSee('Total Due')
        ->assertSee('R 6,000.00')
        ->assertSee('Sep 2026');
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

test('a property manager cannot invoice a rental id outside the active portfolio', function () {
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

    $this->actingAs($user)
        ->get(route('utility-types.index'))
        ->assertSuccessful()
        ->assertSee('Utility types')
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
            'name' => 'Refuse',
        ])
        ->assertRedirect(route('utility-types.index'));

    $this->actingAs($user)
        ->get(route('invoices.create', ['unit_lease_id' => $lease->id]))
        ->assertSuccessful()
        ->assertSee('Parking')
        ->assertSee('Refuse');
});
