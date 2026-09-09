<?php

use App\Enums\AppRole;
use App\Models\Role;
use App\Models\UnitLeaseNoteLine;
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

test('the lease screen keeps notes read-only until edit', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '51', 'Cedar');
    activateRentalPortfolioFor($user, [$lease]);

    $html = $this->actingAs($user)
        ->get(route('units.edit', $lease->unit))
        ->assertSuccessful()
        ->assertSee('Notes')
        ->assertSee('Date')
        ->assertSee('Amount')
        ->assertSee('Note')
        ->assertDontSee('Add note')
        ->getContent();

    expect(substr_count($html, '<tr data-note-line>'))->toBe(2);

    $this->actingAs($user)
        ->get(route('units.edit', ['unit' => $lease->unit, 'lease_mode' => 'edit']))
        ->assertSuccessful()
        ->assertSee('Add note')
        ->assertSee('Remove last line');
});

test('a lease id can store multiple dated note lines', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '52', 'Maple');
    activateRentalPortfolioFor($user, [$lease]);
    $unit = $lease->unit;

    $this->actingAs($user)
        ->put(route('units.update', $unit), leaseScreenSavePayload($unit, [
            'note_lines' => [
                [
                    'noted_on' => '2026-02-01',
                    'amount' => '500.00',
                    'note' => 'Deposit',
                ],
                [
                    'noted_on' => '2026-03-10',
                    'amount' => '-50.50',
                    'note' => 'Credit for paint',
                ],
                [
                    'noted_on' => '',
                    'amount' => '',
                    'note' => '',
                ],
            ],
        ]))
        ->assertRedirect(route('units.edit', $unit))
        ->assertSessionHasNoErrors();

    $lines = $lease->fresh()->noteLines;

    expect($lines)->toHaveCount(2)
        ->and($lines[0]->noted_on?->format('Y-m-d'))->toBe('2026-02-01')
        ->and((string) $lines[0]->amount)->toBe('500.00')
        ->and($lines[0]->note)->toBe('Deposit')
        ->and($lines[1]->noted_on?->format('Y-m-d'))->toBe('2026-03-10')
        ->and((string) $lines[1]->amount)->toBe('-50.50')
        ->and($lines[1]->note)->toBe('Credit for paint');

    $this->actingAs($user)
        ->get(route('units.edit', $lease->unit))
        ->assertSuccessful()
        ->assertSee('value="2026-02-01"', false)
        ->assertSee('value="500.00"', false)
        ->assertSee('value="Deposit"', false)
        ->assertSee('value="2026-03-10"', false);
});

test('incomplete note lines are rejected', function () {
    $user = invoiceManager();
    $lease = invoiceLeaseFor($user, '53', 'Willow');
    activateRentalPortfolioFor($user, [$lease]);
    $unit = $lease->unit;

    $this->actingAs($user)
        ->from(route('units.edit', ['unit' => $unit, 'lease_mode' => 'edit']))
        ->put(route('units.update', $unit), leaseScreenSavePayload($unit, [
            'note_lines' => [[
                'noted_on' => '2026-04-01',
                'amount' => '',
                'note' => 'Missing amount',
            ]],
        ]))
        ->assertRedirect(route('units.edit', ['unit' => $unit, 'lease_mode' => 'edit']))
        ->assertSessionHasErrors([
            'note_lines.0.amount',
        ]);

    expect(UnitLeaseNoteLine::query()->count())->toBe(0);
});
