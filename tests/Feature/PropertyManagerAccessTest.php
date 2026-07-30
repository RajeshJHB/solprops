<?php

use App\Enums\AppRole;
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
