<?php

use App\Enums\AppRole;
use App\Models\Manager;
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

function actingAsManagerUser(): User
{
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    PropertyManager::factory()->for($user)->create();

    $user = $user->fresh(['propertyManager', 'roles']);
    activateRentalPortfolioFor($user);

    return $user->fresh(['propertyManager', 'roles', 'activeRentalPortfolio']);
}

test('property managers can add edit and delete managers', function () {
    $user = actingAsManagerUser();

    $this->actingAs($user)
        ->get(route('managers.index'))
        ->assertSuccessful()
        ->assertSee('Managers')
        ->assertSee('Name *')
        ->assertSee('Tel num')
        ->assertSee('Add manager');

    $this->actingAs($user)
        ->post(route('managers.store'), [
            'name' => 'Pat Manager',
            'address' => '12 Oak Street',
            'telephone' => '021 555 0100',
            'note' => 'Daytime contact',
        ])
        ->assertRedirect(route('managers.index'));

    $manager = Manager::query()->first();

    expect($manager)->not->toBeNull()
        ->and($manager->name)->toBe('Pat Manager')
        ->and($manager->address)->toBe('12 Oak Street')
        ->and($manager->telephone)->toBe('021 555 0100')
        ->and($manager->note)->toBe('Daytime contact')
        ->and($manager->property_manager_id)->toBe($user->propertyManager->id);

    $this->actingAs($user)
        ->put(route('managers.update', $manager), [
            'name' => 'Pat Manager',
            'address' => '14 Oak Street',
            'telephone' => '021 555 0199',
            'note' => 'Updated',
        ])
        ->assertRedirect(route('managers.index'));

    expect($manager->fresh()->address)->toBe('14 Oak Street')
        ->and($manager->fresh()->telephone)->toBe('021 555 0199')
        ->and($manager->fresh()->note)->toBe('Updated');

    $this->actingAs($user)
        ->delete(route('managers.destroy', $manager))
        ->assertRedirect(route('managers.index'));

    expect(Manager::query()->count())->toBe(0);
});

test('manager names are unique within a workspace', function () {
    $user = actingAsManagerUser();
    Manager::factory()->for($user->propertyManager)->create(['name' => 'Pat Manager']);

    $this->actingAs($user)
        ->from(route('managers.index'))
        ->post(route('managers.store'), [
            'name' => 'Pat Manager',
        ])
        ->assertRedirect(route('managers.index'))
        ->assertSessionHasErrors('name');
});

test('an assigned manager cannot be deleted', function () {
    $user = actingAsManagerUser();
    $lease = invoiceLeaseFor($user, '4', 'Pine');
    $manager = Manager::factory()->for($user->propertyManager)->create(['name' => 'Assigned']);
    $lease->forceFill(['manager_id' => $manager->id])->save();
    $lease->unit?->forceFill(['manager_id' => $manager->id])->save();

    $this->actingAs($user)
        ->from(route('managers.index'))
        ->delete(route('managers.destroy', $manager))
        ->assertRedirect(route('managers.index'))
        ->assertSessionHas('error');

    $this->assertModelExists($manager);
});

test('lease forms include a manager pick list and persist the selection', function () {
    $user = actingAsManagerUser();
    $lease = invoiceLeaseFor($user, '6', 'Cedar');
    $manager = Manager::factory()->for($user->propertyManager)->create(['name' => 'Ivy Manager']);
    activateRentalPortfolioFor($user, [$lease]);
    $user = $user->fresh(['propertyManager', 'roles', 'activeRentalPortfolio']);

    $this->actingAs($user)
        ->get(route('units.edit', ['unit' => $lease->unit, 'lease_mode' => 'edit']))
        ->assertSuccessful()
        ->assertSee('Manager *')
        ->assertSee('Ivy Manager');

    $this->actingAs($user)
        ->put(route('units.update', $lease->unit), leaseScreenSavePayload($lease->unit, [
            'manager_id' => $manager->id,
            'lease_start_date' => '2026-01-01',
            'lease_end_date' => '2026-12-31',
        ]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($lease->unit->fresh()->manager_id)->toBe($manager->id)
        ->and($lease->fresh()->manager_id)->toBe($manager->id);
});

test('manager create requires an active rental portfolio', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    PropertyManager::factory()->for($user)->create();
    $user = $user->fresh(['propertyManager', 'roles']);

    $this->actingAs($user)
        ->post(route('managers.store'), [
            'name' => 'Blocked Manager',
        ])
        ->assertForbidden();
});
