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

test('self registration creates property manager and landlord roles with a nicknamed portfolio', function () {
    $response = $this->post('/register', [
        'name' => 'Ada Manager',
        'email' => 'ada@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'portfolio_nickname' => 'Ada Portfolio',
    ]);

    $response->assertRedirect(route('verification.notice'));

    $user = User::query()->where('email', 'ada@example.com')->first();

    expect($user)->not->toBeNull()
        ->and($user->isPropertyManager())->toBeTrue()
        ->and($user->isLandlord())->toBeTrue();

    $portfolio = $user->fresh()->propertyManager;

    expect($portfolio)->not->toBeNull()
        ->and($portfolio->nickname)->toBe('Ada Portfolio')
        ->and($portfolio->licence_tier)->toBe(LicenceTier::One)
        ->and($portfolio->max_properties)->toBe(1)
        ->and(PropertyManager::query()->where('user_id', $user->id)->exists())->toBeTrue();
});

test('registration rejects duplicate portfolio nicknames', function () {
    PropertyManager::factory()->create(['nickname' => 'Taken Nick']);

    $this->post('/register', [
        'name' => 'Other User',
        'email' => 'other@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'portfolio_nickname' => 'Taken Nick',
    ])->assertSessionHasErrors('portfolio_nickname');
});
