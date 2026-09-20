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

test('authenticated users can log out with a post request', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('logout'))
        ->assertRedirect('/');

    $this->assertGuest();
});

test('authenticated users can log out with a get request', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('logout'))
        ->assertRedirect('/');

    $this->assertGuest();
});

test('guests are sent to login instead of a logout method error', function () {
    $this->get(route('logout'))
        ->assertRedirect(route('login'));
});

test('the app menu logout control posts to logout', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertSuccessful()
        ->assertSee('method="POST"', false)
        ->assertSee('action="'.route('logout').'"', false)
        ->assertDontSee('href="'.route('logout').'"', false);
});
