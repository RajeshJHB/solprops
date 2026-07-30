<?php

use App\Enums\AppRole;
use App\Enums\UnitConfiguration;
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

function propertyDetailsManager(): User
{
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    PropertyManager::factory()->for($user)->create();

    return $user->fresh(['propertyManager', 'roles']);
}

test('single unit property details opens unit create when no unit exists', function () {
    $user = propertyDetailsManager();
    $property = Property::factory()->for($user->propertyManager)->create([
        'unit_configuration' => UnitConfiguration::Single,
    ]);

    $this->actingAs($user)
        ->get(route('property-details.show', $property))
        ->assertRedirect(route('units.create', ['property_id' => $property->id]));
});

test('multiple unit property details shows the units list page', function () {
    $user = propertyDetailsManager();
    $property = Property::factory()->for($user->propertyManager)->create([
        'unit_configuration' => UnitConfiguration::Multiple,
    ]);

    $this->actingAs($user)
        ->get(route('property-details.show', $property))
        ->assertSuccessful()
        ->assertSee('Add unit')
        ->assertSee($property->building_name);
});

test('units index redirects to property details', function () {
    $user = propertyDetailsManager();

    $this->actingAs($user)
        ->get(route('units.index'))
        ->assertRedirect(route('property-details.index'));
});
