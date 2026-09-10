<?php

use App\Enums\AppRole;
use App\Enums\TaxInclusion;
use App\Models\Landlord;
use App\Models\Role;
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

test('the landlord edit screen includes a tax section', function () {
    $user = invoiceManager();
    $landlord = Landlord::factory()->for($user->propertyManager)->create([
        'charge_tax' => false,
        'vat_number' => null,
    ]);
    activateRentalPortfolioFor($user);

    $this->actingAs($user)
        ->get(route('landlords.edit', $landlord))
        ->assertSuccessful()
        ->assertSee('Tax')
        ->assertSee('Charge Tax')
        ->assertSee('Tax Number')
        ->assertSee('Type of Tax')
        ->assertSee('Tax percentage')
        ->assertSee('Included in amounts')
        ->assertSee('Excluded from amounts');
});

test('a property manager can save tax details when charge tax is selected', function () {
    $user = invoiceManager();
    $landlord = Landlord::factory()->for($user->propertyManager)->create([
        'charge_tax' => false,
        'vat_number' => null,
    ]);
    activateRentalPortfolioFor($user);

    $this->actingAs($user)
        ->put(route('landlords.update', $landlord), landlordSavePayload($landlord, [
            'charge_tax' => '1',
            'vat_number' => '4123456789',
            'tax_type' => 'VAT',
            'tax_percentage' => '15',
            'tax_inclusion' => TaxInclusion::Excluded->value,
        ]))
        ->assertRedirect(route('landlords.show', $landlord))
        ->assertSessionHasNoErrors();

    $landlord->refresh();

    expect($landlord->charge_tax)->toBeTrue()
        ->and($landlord->vat_number)->toBe('4123456789')
        ->and($landlord->tax_type)->toBe('VAT')
        ->and($landlord->tax_percentage)->toBe('15.00')
        ->and($landlord->tax_inclusion)->toBe(TaxInclusion::Excluded);

    $this->actingAs($user)
        ->get(route('landlords.show', $landlord))
        ->assertSuccessful()
        ->assertSee('Tax Number')
        ->assertSee('4123456789')
        ->assertSee('VAT')
        ->assertSee('15.00%')
        ->assertSee('Excluded from amounts');
});

test('charge tax requires tax number type percentage and inclusion', function () {
    $user = invoiceManager();
    $landlord = Landlord::factory()->for($user->propertyManager)->create([
        'charge_tax' => false,
        'vat_number' => null,
    ]);
    activateRentalPortfolioFor($user);

    $this->actingAs($user)
        ->from(route('landlords.edit', $landlord))
        ->put(route('landlords.update', $landlord), landlordSavePayload($landlord, [
            'charge_tax' => '1',
        ]))
        ->assertRedirect(route('landlords.edit', $landlord))
        ->assertSessionHasErrors(['vat_number', 'tax_type', 'tax_percentage', 'tax_inclusion']);
});

test('turning off charge tax clears tax details', function () {
    $user = invoiceManager();
    $landlord = Landlord::factory()->for($user->propertyManager)->chargingTax()->create();
    activateRentalPortfolioFor($user);

    $this->actingAs($user)
        ->put(route('landlords.update', $landlord), landlordSavePayload($landlord, [
            'charge_tax' => '0',
        ]))
        ->assertRedirect(route('landlords.show', $landlord))
        ->assertSessionHasNoErrors();

    $landlord->refresh();

    expect($landlord->charge_tax)->toBeFalse()
        ->and($landlord->vat_number)->toBeNull()
        ->and($landlord->tax_type)->toBeNull()
        ->and($landlord->tax_percentage)->toBeNull()
        ->and($landlord->tax_inclusion)->toBeNull();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function landlordSavePayload(Landlord $landlord, array $overrides = []): array
{
    return array_merge([
        'unique_code' => $landlord->unique_code,
        'title' => $landlord->title?->value,
        'company_name' => $landlord->company_name,
        'first_name' => $landlord->first_name,
        'middle_name' => $landlord->middle_name,
        'surname' => $landlord->surname,
        'telephone' => $landlord->telephone,
        'email' => $landlord->email,
        'company_registration_number' => $landlord->company_registration_number,
        'postal_address' => $landlord->postal_address,
        'physical_address' => $landlord->physical_address,
        'charge_tax' => '0',
    ], $overrides);
}
