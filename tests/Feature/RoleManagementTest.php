<?php

use App\Enums\AppRole;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    Role::ensureSystemRoles();
});

function roleManagerUser(): User
{
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::RoleManager->value)->first());

    return $user->fresh(['roles']);
}

test('role seeder prepopulates the four system roles', function () {
    Role::query()->delete();

    $this->seed(RoleSeeder::class);

    expect(Role::query()->orderBy('number')->get(['number', 'name'])->map->only(['number', 'name'])->all())
        ->toBe([
            ['number' => 1, 'name' => 'Role Manager'],
            ['number' => 2, 'name' => 'Property Manager'],
            ['number' => 3, 'name' => 'Landlord'],
            ['number' => 4, 'name' => 'Tenant'],
        ]);
});

test('the role management page lists system roles without edit or delete actions', function () {
    $user = roleManagerUser();

    $this->actingAs($user)
        ->get(route('roles.index'))
        ->assertSuccessful()
        ->assertSee('Role Management')
        ->assertSee('Role_1')
        ->assertSee('Role Manager')
        ->assertSee('Role_2')
        ->assertSee('Property Manager')
        ->assertSee('Role_3')
        ->assertSee('Landlord')
        ->assertSee('Role_4')
        ->assertSee('Tenant')
        ->assertSee('System role')
        ->assertDontSee('onclick="editRole"', false)
        ->assertDontSee(route('roles.destroy', Role::query()->where('number', 1)->first()), false);
});

test('system roles cannot be renamed', function (AppRole $role) {
    $user = roleManagerUser();
    $systemRole = Role::query()->where('number', $role->value)->firstOrFail();
    $originalName = $systemRole->name;

    $this->actingAs($user)
        ->put(route('roles.update', $systemRole), [
            'name' => 'Renamed '.$role->label(),
        ])
        ->assertForbidden();

    expect($systemRole->fresh()->name)->toBe($originalName);
})->with(AppRole::cases());

test('system roles cannot be deleted', function (AppRole $role) {
    $user = roleManagerUser();
    $systemRole = Role::query()->where('number', $role->value)->firstOrFail();

    $this->actingAs($user)
        ->from(route('roles.index'))
        ->delete(route('roles.destroy', $systemRole))
        ->assertRedirect(route('roles.index'))
        ->assertSessionHas('error');

    $this->assertModelExists($systemRole);
})->with(AppRole::cases());

test('a custom role can be added edited and deleted', function () {
    $user = roleManagerUser();

    $this->actingAs($user)
        ->post(route('roles.store'), [
            'name' => 'Inspector',
        ])
        ->assertRedirect(route('roles.index'));

    $custom = Role::query()->where('name', 'Inspector')->first();

    expect($custom)->not->toBeNull()
        ->and($custom->number)->toBe(5)
        ->and($custom->isProtected())->toBeFalse();

    $this->actingAs($user)
        ->get(route('roles.index'))
        ->assertSuccessful()
        ->assertSee('Inspector')
        ->assertSee('editRole('.$custom->id.')', false)
        ->assertSee(route('roles.destroy', $custom), false);

    $this->actingAs($user)
        ->put(route('roles.update', $custom), [
            'name' => 'Site Inspector',
        ])
        ->assertRedirect(route('roles.index'));

    expect($custom->fresh()->name)->toBe('Site Inspector');

    $this->actingAs($user)
        ->delete(route('roles.destroy', $custom))
        ->assertRedirect(route('roles.index'));

    $this->assertModelMissing($custom);
});
