<?php

use App\Enums\AppRole;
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

test('role managers without a portfolio are provisioned when visiting portfolio pages', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::RoleManager->value)->first());

    expect($user->isPropertyManager())->toBeFalse()
        ->and($user->propertyManager)->toBeNull();

    $this->actingAs($user)
        ->get(route('banks.index'))
        ->assertSuccessful();

    $user->refresh();

    expect($user->isPropertyManager())->toBeTrue()
        ->and($user->propertyManager)->not->toBeNull()
        ->and($user->propertyManager->max_properties)->toBe(1);
});

test('role managers can view all properties even without those rental ids in their active portfolio', function () {
    $roleManager = User::factory()->create();
    $roleManager->roles()->attach(Role::query()->where('number', AppRole::RoleManager->value)->first());

    $owner = User::factory()->create();
    $owner->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    $workspace = PropertyManager::factory()->for($owner)->create();
    $property = Property::factory()->for($workspace)->create([
        'building_name' => 'Hidden From Scope',
        'building_nick_name' => 'HIDE-1',
    ]);

    $this->actingAs($roleManager)
        ->get(route('properties.index'))
        ->assertSuccessful();

    // Visiting banks provisions Role Manager as PM; properties should still be global.
    $this->actingAs($roleManager->fresh(['roles', 'propertyManager']))
        ->get(route('properties.index'))
        ->assertSuccessful()
        ->assertSee('Hidden From Scope')
        ->assertSee('HIDE-1')
        ->assertSee('Viewing all properties across every workspace.');

    $this->actingAs($roleManager->fresh(['roles', 'propertyManager']))
        ->get(route('properties.show', $property))
        ->assertSuccessful()
        ->assertSee('Hidden From Scope');
});
