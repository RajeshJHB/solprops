<?php

use App\Enums\AppRole;
use App\Enums\JournalKind;
use App\Models\JournalType;
use App\Models\Role;
use App\Models\UnitLeaseDefaultLine;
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

test('the lease screen keeps utility profile and defaults read-only until edit', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '41', 'Pine');
    activateRentalPortfolioFor($user, [$lease]);

    $html = $this->actingAs($user)
        ->get(route('units.edit', $lease->unit))
        ->assertSuccessful()
        ->assertSee('Utility profile')
        ->assertSee('Default debits / credits')
        ->assertDontSee('Add debit / credit line')
        ->assertDontSee('Save profile')
        ->assertDontSee('Save Defaults')
        ->getContent();

    expect(substr_count($html, '<tr data-default-line>'))->toBe(2);

    $this->actingAs($user)
        ->get(route('units.edit', ['unit' => $lease->unit, 'lease_mode' => 'edit']))
        ->assertSuccessful()
        ->assertSee('Add debit / credit line')
        ->assertDontSee('Save profile')
        ->assertDontSee('Save Defaults');
});

test('a lease id can store default debit and credit lines', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '42', 'Oak');
    activateRentalPortfolioFor($user, [$lease]);
    DefaultJournalTypes::ensureFor($user->propertyManager);

    $rent = JournalType::query()->where('slug', 'rent')->firstOrFail();
    $payment = JournalType::query()->where('slug', 'payments')->firstOrFail();
    $unit = $lease->unit;

    $this->actingAs($user)
        ->put(route('units.update', $unit), leaseScreenSavePayload($unit, [
            'default_lines' => [
                [
                    'kind' => JournalKind::Debit->value,
                    'journal_type_id' => $rent->id,
                    'amount' => '1500.00',
                ],
                [
                    'kind' => JournalKind::Credit->value,
                    'journal_type_id' => $payment->id,
                    'amount' => '200.00',
                ],
                [
                    'kind' => '',
                    'journal_type_id' => '',
                    'amount' => '',
                ],
            ],
        ]))
        ->assertRedirect(route('units.edit', $unit))
        ->assertSessionHasNoErrors();

    $lines = $lease->fresh()->defaultLines;

    expect($lines)->toHaveCount(2)
        ->and($lines[0]->kind)->toBe(JournalKind::Debit)
        ->and($lines[0]->journal_type_id)->toBe($rent->id)
        ->and((string) $lines[0]->amount)->toBe('1500.00')
        ->and($lines[1]->kind)->toBe(JournalKind::Credit)
        ->and($lines[1]->journal_type_id)->toBe($payment->id)
        ->and((string) $lines[1]->amount)->toBe('200.00');

    $this->actingAs($user)
        ->get(route('units.edit', $lease->unit))
        ->assertSuccessful()
        ->assertSee('value="'.$rent->id.'" selected', false)
        ->assertSee('value="'.$payment->id.'" selected', false);
});

test('incomplete default lines are rejected', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '43', 'Elm');
    activateRentalPortfolioFor($user, [$lease]);
    DefaultJournalTypes::ensureFor($user->propertyManager);
    $unit = $lease->unit;

    $this->actingAs($user)
        ->from(route('units.edit', ['unit' => $unit, 'lease_mode' => 'edit']))
        ->put(route('units.update', $unit), leaseScreenSavePayload($unit, [
            'default_lines' => [[
                'kind' => JournalKind::Debit->value,
                'journal_type_id' => '',
                'amount' => '',
            ]],
        ]))
        ->assertRedirect(route('units.edit', ['unit' => $unit, 'lease_mode' => 'edit']))
        ->assertSessionHasErrors([
            'default_lines.0.journal_type_id',
            'default_lines.0.amount',
        ]);

    expect(UnitLeaseDefaultLine::query()->count())->toBe(0);
});

test('new invoices are seeded with the lease id default lines', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '44', 'Birch');
    activateRentalPortfolioFor($user, [$lease]);
    DefaultJournalTypes::ensureFor($user->propertyManager);

    $rent = JournalType::query()->where('slug', 'rent')->firstOrFail();
    $payment = JournalType::query()->where('slug', 'payments')->firstOrFail();

    UnitLeaseDefaultLine::factory()->create([
        'unit_lease_id' => $lease->id,
        'kind' => JournalKind::Debit,
        'journal_type_id' => $rent->id,
        'amount' => 1500,
        'sort_order' => 0,
    ]);
    UnitLeaseDefaultLine::factory()->create([
        'unit_lease_id' => $lease->id,
        'kind' => JournalKind::Credit,
        'journal_type_id' => $payment->id,
        'amount' => 200,
        'sort_order' => 1,
    ]);

    $html = $this->actingAs($user)
        ->get(route('invoices.create', ['unit_lease_id' => $lease->id]))
        ->assertSuccessful()
        ->assertSee('value="'.$rent->id.'" data-slug="rent" selected', false)
        ->assertSee('value="'.$payment->id.'" data-slug="payments" selected', false)
        ->assertSee('1500.00')
        ->assertSee('200.00')
        ->getContent();

    expect(substr_count($html, 'data-line="journal"'))->toBe(3);
});
