<?php

use App\Enums\AppRole;
use App\Enums\LicenceTier;
use App\Models\Bank;
use App\Models\Property;
use App\Models\PropertyManager;
use App\Models\Role;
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

function actingAsPropertyManager(): User
{
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    PropertyManager::factory()->for($user)->create();

    return $user->fresh(['propertyManager', 'roles']);
}

test('property managers can create banks with branch swift and note', function () {
    $user = actingAsPropertyManager();

    $this->actingAs($user)
        ->post(route('banks.store'), [
            'name' => 'First National',
            'branch_code' => '250655',
            'swift_code' => 'FIRNZAJJ',
            'note' => 'Main clearing bank',
        ])
        ->assertRedirect(route('banks.index'));

    $bank = Bank::query()->first();

    expect($bank)->not->toBeNull()
        ->and($bank->name)->toBe('First National')
        ->and($bank->branch_code)->toBe('250655')
        ->and($bank->swift_code)->toBe('FIRNZAJJ')
        ->and($bank->note)->toBe('Main clearing bank')
        ->and($bank->property_manager_id)->toBe($user->propertyManager->id);
});

test('property create is blocked when licence limit is reached', function () {
    $user = actingAsPropertyManager();
    $portfolio = $user->propertyManager;
    $portfolio->applyLicence(LicenceTier::One);

    Property::factory()->for($portfolio)->create();

    $this->actingAs($user)
        ->post(route('properties.store'), [
            'building_name' => 'Second Building',
            'building_nick_name' => 'SEC-2',
            'building_address' => '1 Test Road',
            'unit_configuration' => 'single',
            'note' => null,
        ])
        ->assertRedirect(route('properties.index'))
        ->assertSessionHas('error');

    expect(Property::query()->count())->toBe(1);
});
