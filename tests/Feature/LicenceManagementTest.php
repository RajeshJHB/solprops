<?php

use App\Enums\AppRole;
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

test('the licences page lists property manager users with their own lease id limit', function () {
    $admin = User::factory()->create(['name' => 'Role Admin']);
    $admin->roles()->attach(Role::query()->where('number', AppRole::RoleManager->value)->first());

    $managerUser = User::factory()->create([
        'name' => 'Ivy Manager',
        'email' => 'ivy@example.test',
    ]);
    $managerUser->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    $workspace = PropertyManager::factory()->for($managerUser)->create();
    $managerUser->forceFill(['active_property_manager_id' => $workspace->id])->save();

    $landlordOnly = User::factory()->create(['name' => 'Cursor']);
    $landlordOnly->roles()->attach(Role::query()->where('number', AppRole::Landlord->value)->first());
    $landlordOnly->forceFill(['active_property_manager_id' => $workspace->id])->save();

    $this->actingAs($admin)
        ->get(route('licences.index'))
        ->assertSuccessful()
        ->assertSee('Users')
        ->assertSee('Current licence')
        ->assertSee('Update')
        ->assertSee('Ivy Manager')
        ->assertSee('ivy@example.test')
        ->assertSee('1 active lease ID')
        ->assertDontSee('Cursor')
        ->assertDontSee('>Portfolio</th>', false)
        ->assertDontSee('name="licence_tier"', false);
});

test('updating one users licence does not change another user on the same workspace', function () {
    $admin = User::factory()->create(['name' => 'Admin']);
    $admin->roles()->attach(Role::query()->where('number', AppRole::RoleManager->value)->first());
    $admin->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());

    $other = User::factory()->create(['name' => 'Rajesh_T']);
    $other->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());

    $workspace = PropertyManager::factory()->create();
    $admin->forceFill([
        'active_property_manager_id' => $workspace->id,
        'max_active_lease_ids' => 1,
    ])->save();
    $other->forceFill([
        'active_property_manager_id' => $workspace->id,
        'max_active_lease_ids' => 1,
    ])->save();

    $this->actingAs($admin)
        ->put(route('licences.update', $admin), [
            'max_active_lease_ids' => 7,
        ])
        ->assertRedirect(route('licences.index'));

    expect($admin->fresh()->max_active_lease_ids)->toBe(7)
        ->and($other->fresh()->max_active_lease_ids)->toBe(1);
});

test('role managers can update the number of active lease ids a user may have', function () {
    $admin = User::factory()->create();
    $admin->roles()->attach(Role::query()->where('number', AppRole::RoleManager->value)->first());

    $managerUser = User::factory()->create();
    $managerUser->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());

    $this->actingAs($admin)
        ->put(route('licences.update', $managerUser), [
            'max_active_lease_ids' => 25,
        ])
        ->assertRedirect(route('licences.index'));

    expect($managerUser->fresh()->max_active_lease_ids)->toBe(25)
        ->and($managerUser->fresh()->licenceLabel())->toBe('25 active lease IDs');
});

test('role managers can grant an unlimited licence to a user', function () {
    $admin = User::factory()->create();
    $admin->roles()->attach(Role::query()->where('number', AppRole::RoleManager->value)->first());

    $managerUser = User::factory()->create();
    $managerUser->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());

    $this->actingAs($admin)
        ->put(route('licences.update', $managerUser), [
            'unlimited' => '1',
        ])
        ->assertRedirect(route('licences.index'));

    expect($managerUser->fresh()->isUnlimited())->toBeTrue()
        ->and($managerUser->fresh()->licenceLabel())->toBe('Unlimited');
});

test('non role managers cannot update licences', function () {
    $managerUser = User::factory()->create();
    $managerUser->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());

    $this->actingAs($managerUser)
        ->put(route('licences.update', $managerUser), [
            'max_active_lease_ids' => 100,
        ])
        ->assertForbidden();
});
