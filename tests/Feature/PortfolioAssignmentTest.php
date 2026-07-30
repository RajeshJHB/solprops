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

function portfolioUser(string $nickname = 'Portfolio A'): User
{
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    PropertyManager::factory()->for($user)->create(['nickname' => $nickname]);

    return $user->fresh(['propertyManager', 'roles']);
}

test('role manager can reassign a users active portfolio and orphan the previous one', function () {
    $admin = User::factory()->create();
    $admin->roles()->attach(Role::query()->where('number', AppRole::RoleManager->value)->first());
    PropertyManager::factory()->for($admin)->create(['nickname' => 'Admin Portfolio']);

    $user = portfolioUser('User Portfolio');
    $other = portfolioUser('Other Portfolio');

    $oldPortfolioId = $user->active_property_manager_id;
    $targetPortfolioId = $other->active_property_manager_id;

    $roleIds = $user->roles->pluck('id')->all();

    $this->actingAs($admin->fresh())
        ->post(route('user-roles.bulk-update'), [
            'users' => [
                $user->id => [
                    'roles' => $roleIds,
                    'active_property_manager_id' => $targetPortfolioId,
                ],
            ],
        ])
        ->assertRedirect(route('user-roles.index'));

    $user->refresh();
    $oldPortfolio = PropertyManager::query()->findOrFail($oldPortfolioId);

    expect($user->active_property_manager_id)->toBe($targetPortfolioId)
        ->and($oldPortfolio->user_id)->toBeNull()
        ->and($oldPortfolio->isOrphaned())->toBeTrue();
});

test('users can rename their active portfolio nickname when unique', function () {
    $user = portfolioUser('Original Nick');

    $this->actingAs($user)
        ->put(route('portfolio.nickname'), [
            'nickname' => 'Renamed Nick',
        ])
        ->assertRedirect();

    expect($user->fresh()->propertyManager->nickname)->toBe('Renamed Nick');
});

test('users cannot rename portfolio to an existing nickname', function () {
    portfolioUser('Taken Nick');
    $user = portfolioUser('My Nick');

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->put(route('portfolio.nickname'), [
            'nickname' => 'Taken Nick',
        ])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasErrors('nickname');
});
