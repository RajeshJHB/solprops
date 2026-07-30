<?php

use App\Enums\AppRole;
use App\Enums\TenantPersonKind;
use App\Models\PropertyManager;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\TenantPerson;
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

test('property managers can add unlimited tenant contacts and occupants', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    $portfolio = PropertyManager::factory()->for($user)->create();
    $tenant = Tenant::factory()->for($portfolio)->create([
        'primary_phone' => '0821111111',
        'email' => 'tenant@example.com',
        'id_type' => 'national_id',
        'id_number' => '9001015800088',
    ]);

    $this->actingAs($user)
        ->post(route('tenants.people.store', $tenant), [
            'kind' => TenantPersonKind::Contact->value,
            'title' => 'Mr',
            'name' => 'Sam',
            'surname' => 'Helper',
            'phone' => '0832222222',
            'email' => 'sam@example.com',
            'id_type' => 'passport',
            'id_number' => 'A1234567',
            'note' => 'Emergency',
        ])
        ->assertRedirect(route('tenants.edit', $tenant));

    $this->actingAs($user)
        ->post(route('tenants.people.store', $tenant), [
            'kind' => TenantPersonKind::Occupant->value,
            'title' => 'Ms',
            'name' => 'Alex',
            'surname' => 'Roomie',
            'phone' => null,
            'email' => null,
            'id_type' => null,
            'id_number' => null,
            'note' => null,
        ])
        ->assertRedirect(route('tenants.edit', $tenant));

    $contact = $tenant->fresh()->contacts->first();

    expect(TenantPerson::query()->where('tenant_id', $tenant->id)->count())->toBe(2)
        ->and($tenant->fresh()->contacts)->toHaveCount(1)
        ->and($tenant->fresh()->occupants)->toHaveCount(1)
        ->and($tenant->fresh()->primary_phone)->toBe('0821111111')
        ->and($tenant->fresh()->email)->toBe('tenant@example.com')
        ->and($tenant->fresh()->id_number)->toBe('9001015800088')
        ->and($contact->email)->toBe('sam@example.com')
        ->and($contact->id_number)->toBe('A1234567');
});

test('property managers can update tenant contacts and occupants', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    $portfolio = PropertyManager::factory()->for($user)->create();
    $tenant = Tenant::factory()->for($portfolio)->create();
    $contact = TenantPerson::factory()->for($tenant)->create([
        'kind' => TenantPersonKind::Contact,
        'name' => 'Sam',
        'surname' => 'Helper',
        'phone' => '0832222222',
        'email' => 'sam@example.com',
    ]);

    $this->actingAs($user)
        ->put(route('tenants.people.update', [$tenant, $contact]), [
            'title' => 'Mr',
            'name' => 'Samuel',
            'surname' => 'Helpers',
            'phone' => '0839999999',
            'email' => 'samuel@example.com',
            'id_type' => 'passport',
            'id_number' => 'B7654321',
            'note' => 'Updated emergency',
            'editing_person_id' => $contact->id,
        ])
        ->assertRedirect(route('tenants.edit', $tenant));

    $contact->refresh();

    expect($contact->name)->toBe('Samuel')
        ->and($contact->surname)->toBe('Helpers')
        ->and($contact->phone)->toBe('0839999999')
        ->and($contact->email)->toBe('samuel@example.com')
        ->and($contact->id_number)->toBe('B7654321')
        ->and($contact->note)->toBe('Updated emergency');
});

test('property managers can store tenant email and id details', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::query()->where('number', AppRole::PropertyManager->value)->first());
    PropertyManager::factory()->for($user)->create();

    $this->actingAs($user)
        ->post(route('tenants.store'), [
            'title' => 'Mr',
            'name' => 'Jordan',
            'middle_name' => 'Lee',
            'surname' => 'Patel',
            'primary_phone' => '0823333333',
            'email' => 'jordan@example.com',
            'id_type' => 'drivers_licence',
            'id_number' => 'DL998877',
        ])
        ->assertRedirect();

    $tenant = Tenant::query()->where('email', 'jordan@example.com')->first();

    expect($tenant)->not->toBeNull()
        ->and($tenant->id_type->value)->toBe('drivers_licence')
        ->and($tenant->id_number)->toBe('DL998877')
        ->and($tenant->middle_name)->toBe('Lee');
});
