<?php

use App\Enums\AppRole;
use App\Enums\LicenceTier;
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

test('role managers can update a property manager licence manually', function () {
    $admin = User::factory()->create();
    $admin->roles()->attach(Role::query()->where('number', AppRole::RoleManager->value)->first());

    $managerUser = User::factory()->create();
    $portfolio = PropertyManager::factory()->for($managerUser)->create();

    $this->actingAs($admin)
        ->put(route('licences.update', $portfolio), [
            'licence_tier' => LicenceTier::Fifty->value,
        ])
        ->assertRedirect(route('licences.index'));

    $portfolio->refresh();

    expect($portfolio->licence_tier)->toBe(LicenceTier::Fifty)
        ->and($portfolio->max_properties)->toBe(50);
});

test('non role managers cannot update licences', function () {
    $managerUser = User::factory()->create();
    $managerUser->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    $portfolio = PropertyManager::factory()->for($managerUser)->create();

    $this->actingAs($managerUser)
        ->put(route('licences.update', $portfolio), [
            'licence_tier' => LicenceTier::Hundred->value,
        ])
        ->assertForbidden();
});
