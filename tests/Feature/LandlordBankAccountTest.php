<?php

use App\Enums\AppRole;
use App\Models\Bank;
use App\Models\Landlord;
use App\Models\LandlordBankAccount;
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

test('the landlord show page includes an edit action for bank accounts', function () {
    $user = invoiceManager();
    $landlord = Landlord::factory()->for($user->propertyManager)->create();
    $account = LandlordBankAccount::factory()->for($landlord)->create([
        'account_name' => 'Trust Account',
        'account_number' => '123456789',
    ]);
    activateRentalPortfolioFor($user);

    $this->actingAs($user)
        ->get(route('landlords.show', $landlord))
        ->assertSuccessful()
        ->assertSee('Add account')
        ->assertSee(route('landlords.bank-accounts.edit', [$landlord, $account], false), false);
});

test('the bank account edit section is prefilled', function () {
    $user = invoiceManager();
    $workspace = $user->propertyManager;
    $bank = Bank::factory()->for($workspace)->create(['name' => 'Absa']);
    $landlord = Landlord::factory()->for($workspace)->create();
    $account = LandlordBankAccount::factory()->for($landlord)->forBank($bank)->create([
        'account_name' => 'Trust Account',
        'account_number' => '123456789',
        'account_type' => 'Cheque',
        'other_details' => 'Branch 250655',
    ]);
    activateRentalPortfolioFor($user);

    $this->actingAs($user)
        ->get(route('landlords.bank-accounts.edit', [$landlord, $account]))
        ->assertSuccessful()
        ->assertSee('Edit account')
        ->assertSee('Save changes')
        ->assertSee('Trust Account')
        ->assertSee('123456789')
        ->assertSee('Cheque')
        ->assertSee('Branch 250655')
        ->assertSee('Absa')
        ->assertDontSee('Add account');
});

test('a property manager can update a landlord bank account', function () {
    $user = invoiceManager();
    $workspace = $user->propertyManager;
    $bank = Bank::factory()->for($workspace)->create(['name' => 'Nedbank']);
    $landlord = Landlord::factory()->for($workspace)->create();
    $account = LandlordBankAccount::factory()->for($landlord)->create([
        'account_name' => 'Old Name',
        'account_number' => '111',
        'account_type' => 'Cheque',
        'other_details' => 'Original notes',
    ]);
    activateRentalPortfolioFor($user);

    $this->actingAs($user)
        ->put(route('landlords.bank-accounts.update', [$landlord, $account]), [
            'bank_id' => $bank->id,
            'account_name' => 'New Name',
            'account_number' => '999888',
            'account_type' => 'Savings',
            'other_details' => 'Updated notes',
        ])
        ->assertRedirect(route('landlords.show', $landlord));

    $account->refresh();

    expect($account->account_name)->toBe('New Name')
        ->and($account->account_number)->toBe('999888')
        ->and($account->account_type)->toBe('Savings')
        ->and($account->other_details)->toBe('Updated notes')
        ->and($account->bank_id)->toBe($bank->id);
});

test('a bank account cannot be edited for another landlord', function () {
    $user = invoiceManager();
    $workspace = $user->propertyManager;
    $landlord = Landlord::factory()->for($workspace)->create();
    $other = Landlord::factory()->for($workspace)->create();
    $account = LandlordBankAccount::factory()->for($other)->create();
    activateRentalPortfolioFor($user);

    $this->actingAs($user)
        ->get(route('landlords.bank-accounts.edit', [$landlord, $account]))
        ->assertNotFound();

    $this->actingAs($user)
        ->put(route('landlords.bank-accounts.update', [$landlord, $account]), [
            'account_name' => 'Hacked',
            'account_number' => '000',
        ])
        ->assertNotFound();
});

test('updating a bank account requires a name and number', function () {
    $user = invoiceManager();
    $landlord = Landlord::factory()->for($user->propertyManager)->create();
    $account = LandlordBankAccount::factory()->for($landlord)->create();
    activateRentalPortfolioFor($user);

    $this->actingAs($user)
        ->from(route('landlords.bank-accounts.edit', [$landlord, $account]))
        ->put(route('landlords.bank-accounts.update', [$landlord, $account]), [
            'account_name' => '',
            'account_number' => '',
        ])
        ->assertRedirect(route('landlords.bank-accounts.edit', [$landlord, $account]))
        ->assertSessionHasErrors(['account_name', 'account_number']);
});
