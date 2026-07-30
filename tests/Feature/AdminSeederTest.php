<?php

use App\Enums\AppRole;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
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

test('admin seeder creates the role manager with portfolio nickname from config', function () {
    config([
        'admin.name' => 'Sol Admin',
        'admin.email' => 'admin@solprops.test',
        'admin.password' => 'secret-password',
        'admin.portfolio_nickname' => 'Admin HQ',
    ]);

    $this->seed(AdminUserSeeder::class);

    $admin = User::query()->where('email', 'admin@solprops.test')->first();

    expect($admin)->not->toBeNull()
        ->and($admin->name)->toBe('Sol Admin')
        ->and($admin->hasVerifiedEmail())->toBeTrue()
        ->and($admin->isRoleManager())->toBeTrue()
        ->and($admin->propertyManager)->not->toBeNull()
        ->and($admin->propertyManager->nickname)->toBe('Admin HQ');
});

test('admin seeder requires all admin environment values', function () {
    config([
        'admin.name' => 'Sol Admin',
        'admin.email' => null,
        'admin.password' => 'secret-password',
        'admin.portfolio_nickname' => 'Admin HQ',
    ]);

    expect(fn () => $this->seed(AdminUserSeeder::class))
        ->toThrow(RuntimeException::class);
});
